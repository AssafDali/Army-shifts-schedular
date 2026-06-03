<?php

// app/Services/GenerateScheduleService.php

namespace App\Services;

use App\Models\Absence;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\TaskTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * GenerateScheduleService
 *
 * Implements the greedy constraint-satisfaction scheduling algorithm defined in PRD §4.
 *
 * Responsibilities:
 *  - Clear unlocked assignments in the target date range (preserves locked/frozen ones).
 *  - Pre-load all data in bulk (eager loading) to prevent N+1 queries during the loop.
 *  - Iterate shifts chronologically and assign the best eligible soldier to each slot.
 *
 * Hard Constraints (PRD §4 — must never be violated):
 *  1. Role Matching      — candidate must hold the role required by the shift.
 *  2. No Absence Overlap — candidate must not have an active Absence record overlapping.
 *  3. No Shift Overlap   — candidate must not already be assigned to an overlapping shift.
 *  4. Minimum 4-Hour Rest — gap between last shift end and this shift start >= 4 h.
 *     Uses raw Unix-timestamp arithmetic to correctly handle weekend/cross-week boundaries.
 *  5. Daily Assignment Cap — a soldier may work at most MAX_SHIFTS_PER_DAY shifts per
 *     calendar day. Prevents the greedy pass from exhausting all candidates on Day 1,
 *     which was causing Friday/Saturday to be completely empty.
 *
 * Soft Constraints / Fatigue Scoring (PRD §4):
 *  Cost = (W1 × H_total) + (W2 × H_night) − (W3 × R_current) + consecutive-night penalty
 *   H_total   = total hours worked in the 14-day rolling window
 *   H_night   = hours in the night window (22:00–06:00) in the same period
 *   R_current = rest hours before this shift (longer rest lowers cost)
 *
 * Warnings (PRD §4):
 *  If a soldier is assigned with exactly 4 h of rest, has_warning is set to true.
 */
class GenerateScheduleService
{
    // =========================================================================
    // Algorithm constants (tune here without touching business logic)
    // =========================================================================

    /** Total hours weight in the fatigue cost function. */
    private const W1 = 1.0;

    /** Night-hours weight — higher to reflect increased difficulty (PRD §4). */
    private const W2 = 1.5;

    /** Rest hours weight — longer rest reduces cost, favouring the more rested soldier. */
    private const W3 = 0.5;

    /** Hour at which the night window begins (22:00 inclusive). */
    private const NIGHT_START_HOUR = 22;

    /** Hour at which the night window ends (06:00 exclusive). */
    private const NIGHT_END_HOUR = 6;

    /** Hard minimum rest period between consecutive shift assignments, in hours (PRD §4). */
    private const MIN_REST_HOURS = 4;

    /** Number of past days to analyse for fatigue baseline (PRD §4 rolling window). */
    private const HISTORY_DAYS = 14;

    /**
     * Extra cost applied when a candidate's most recent shift AND the current shift
     * are both night shifts, discouraging back-to-back nights (PRD §4).
     */
    private const CONSECUTIVE_NIGHT_PENALTY = 5.0;

    /**
     * Maximum number of shifts a soldier may be assigned to within a single
     * calendar day. Enforcing this distributes load evenly across the full week
     * and prevents the greedy algorithm from leaving weekends completely empty.
     */
    private const MAX_SHIFTS_PER_DAY = 2;

    // =========================================================================
    // Public API
    // =========================================================================

    /**
     * Generate a schedule for all shifts whose start_time falls in [startDate, endDate].
     *
     * @return array{total_shifts: int, required_slots: int, filled_slots: int, missing_slots: int, assigned: int, unfilled: int, warnings: int}
     */
    public function generate(Carbon $startDate, Carbon $endDate, ?Carbon $cutoffDate = null): array
    {
        $stats = ['assigned' => 0, 'unfilled' => 0, 'warnings' => 0];

        /**
         * Wrap everything in a single DB transaction: we delete and re-insert many rows.
         * If any step fails the entire schedule attempt is rolled back (Role_Expertise.md).
         */
        DB::transaction(function () use ($startDate, $endDate, $cutoffDate, &$stats): void {

            // ----------------------------------------------------------------
            // Step 0 — Auto-instantiate shifts for active task templates.
            // ----------------------------------------------------------------
            $this->instantiateShifts($startDate, $endDate);

            // ----------------------------------------------------------------
            // Step 1 — Clear the slate for the scheduling window.
            //           Locked assignments (frozen by admin, PRD §5.B) are preserved.
            // ----------------------------------------------------------------
            $this->clearUnlockedAssignments($startDate, $endDate, $cutoffDate);

            // ----------------------------------------------------------------
            // Step 2 — Determine the rolling-window start date (14 days back).
            //           All data is loaded from here to $endDate in a single
            //           set of queries, preventing N+1 inside the loop.
            // ----------------------------------------------------------------
            $historyStart = $startDate->copy()->subDays(self::HISTORY_DAYS);

            $users          = $this->loadUsers();
            $allAssignments = $this->loadAssignments($historyStart, $endDate);
            $allAbsences    = $this->loadAbsences($historyStart, $endDate);

            // ----------------------------------------------------------------
            // Step 3 — Load target shifts chronologically with their templates
            //           and required-role pivots already eager-loaded.
            // ----------------------------------------------------------------
            $shifts = Shift::with(['taskTemplate.requiredRoles', 'assignments'])
                ->whereBetween('start_time', [$startDate, $endDate])
                ->orderBy('start_time')
                ->get();

            // ----------------------------------------------------------------
            // Step 4 — Greedy assignment loop.
            //           $allAssignments is updated in-memory after each
            //           successful assignment so subsequent shifts see the
            //           new data without extra DB round-trips.
            //
            //           $trackedCounts is a plain PHP array [userId => int]
            //           that is incremented atomically after each assignment.
            //           This prevents the stale-count bug where collection
            //           filters fail to see same-start-time assignments.
            // ----------------------------------------------------------------

            // Initialize tracked counts from pre-existing (locked/preserved)
            // assignments within the scheduling window.
            $trackedCounts = [];
            foreach ($allAssignments as $userId => $userAssigns) {
                $trackedCounts[$userId] = $userAssigns->filter(
                    fn(ShiftAssignment $a) => $a->shift->start_time->gte($startDate)
                        && $a->shift->start_time->lt($endDate)
                )->count();
            }

            // ----------------------------------------------------------------
            // Step 4b — Availability Urgency: pre-compute how many of this
            //           week's shifts each user can actually attend (i.e. are
            //           NOT blocked by an absence). Partial-week soldiers
            //           (returning from leave or departing early) will have a
            //           lower count, which triggers an urgency bonus so the
            //           algorithm "uses them before it loses them".
            // ----------------------------------------------------------------
            $totalShiftCount = $shifts->count();
            $availableSlots  = [];

            foreach ($users as $user) {
                $userAbsences = $allAbsences->get($user->id, collect());
                if ($userAbsences->isEmpty()) {
                    // No absences — available for every shift.
                    $availableSlots[$user->id] = $totalShiftCount;
                    continue;
                }

                $count = 0;
                foreach ($shifts as $s) {
                    $blocked = false;
                    foreach ($userAbsences as $absence) {
                        if ($this->timesOverlap(
                            $absence->start_time, $absence->end_time,
                            $s->start_time, $s->end_time
                        )) {
                            $blocked = true;
                            break;
                        }
                    }
                    if (!$blocked) {
                        $count++;
                    }
                }
                $availableSlots[$user->id] = $count;
            }

            foreach ($shifts as $shift) {
                if (!$shift->taskTemplate) {
                    continue;
                }

                // Mid-week regeneration: skip shifts that fall before the cutoff
                // date. These are historical — their assignments were preserved
                // in clearUnlockedAssignments and are already counted in
                // $allAssignments for fairness scoring.
                if ($cutoffDate && $shift->start_time->lt($cutoffDate)) {
                    continue;
                }

                $this->fillShift($shift, $users, $allAssignments, $allAbsences, $historyStart, $startDate, $trackedCounts, $availableSlots, $totalShiftCount, $stats);
            }

            // ── Calculate final unified stats ──────────────────────────────
            $finalShifts = Shift::with([
                    'taskTemplate' => fn($q) => $q->withTrashed()->with('requiredRoles'),
                    'assignments',
                ])
                ->where('start_time', '>=', $startDate)
                ->where('start_time', '<', $endDate)
                ->get()
                ->reject(function (Shift $shift) {
                    return $shift->taskTemplate?->trashed() && $shift->assignments->isEmpty();
                });

            $totalShifts   = $finalShifts->count();
            $requiredSlots = $finalShifts->sum(function (Shift $shift) {
                if (!$shift->taskTemplate) {
                    return 0;
                }
                return $shift->taskTemplate->requiredRoles->sum(fn($role) => (int)$role->pivot->required_count);
            });
            $filledSlots   = $finalShifts->sum(fn(Shift $s) => $s->assignments->count());
            $missingSlots  = $requiredSlots - $filledSlots;
            $warningsCount = $finalShifts->sum(fn(Shift $s) => $s->assignments->where('has_warning', true)->count());

            $stats = [
                'total_shifts'   => $totalShifts,
                'required_slots' => $requiredSlots,
                'filled_slots'   => $filledSlots,
                'missing_slots'  => $missingSlots,
                'assigned'       => $filledSlots,
                'unfilled'       => $missingSlots,
                'warnings'       => $warningsCount,
            ];
        });

        return $stats;
    }

    // =========================================================================
    // Core Scheduling Logic
    // =========================================================================

    /**
     * Instantiates missing shifts for all active task templates
     * within the specified date range based on their schedule_type.
     */
    private function instantiateShifts(Carbon $startDate, Carbon $endDate): void
    {
        $templates = TaskTemplate::all();

        foreach ($templates as $template) {
            // Safety fallback: prevent infinite loop if duration is missing or <= 0
            if (!$template->duration_minutes || $template->duration_minutes <= 0) {
                continue;
            }

            if ($template->schedule_type === '24_7') {
                $currentTime = $startDate->copy();
                while ($currentTime->lt($endDate)) {
                    $this->createShiftIfMissing($template, $currentTime);
                    $currentTime->addMinutes($template->duration_minutes);
                }
            } elseif ($template->schedule_type === 'daily' && $template->start_time) {
                [$hour, $minute] = explode(':', $template->start_time);
                $dayCursor = $startDate->copy();
                while ($dayCursor->lt($endDate)) {
                    $shiftStart = $dayCursor->copy()->setTime((int)$hour, (int)$minute);
                    if ($shiftStart->gte($startDate) && $shiftStart->lt($endDate)) {
                        $this->createShiftIfMissing($template, $shiftStart);
                    }
                    $dayCursor->addDay();
                }
            } elseif ($template->schedule_type === 'specific_days' && $template->start_time && is_array($template->days_of_week)) {
                [$hour, $minute] = explode(':', $template->start_time);
                $dayCursor = $startDate->copy();
                while ($dayCursor->lt($endDate)) {
                    // Carbon's dayOfWeek: 0 = Sunday, 6 = Saturday (Matches our HTML form)
                    if (in_array($dayCursor->dayOfWeek, $template->days_of_week, false)) {
                        $shiftStart = $dayCursor->copy()->setTime((int)$hour, (int)$minute);
                        if ($shiftStart->gte($startDate) && $shiftStart->lt($endDate)) {
                            $this->createShiftIfMissing($template, $shiftStart);
                        }
                    }
                    $dayCursor->addDay();
                }
            } elseif ($template->schedule_type === 'one_off' && $template->specific_date && $template->start_time) {
                [$hour, $minute] = explode(':', $template->start_time);
                $shiftStart = Carbon::parse($template->specific_date)->setTime((int)$hour, (int)$minute);
                if ($shiftStart->gte($startDate) && $shiftStart->lt($endDate)) {
                    $this->createShiftIfMissing($template, $shiftStart);
                }
            }
        }
    }

    private function createShiftIfMissing(TaskTemplate $template, Carbon $shiftStart): void
    {
        $shiftEnd = $shiftStart->copy()->addMinutes($template->duration_minutes);
        Shift::firstOrCreate([
            'task_template_id' => $template->id,
            'start_time'       => $shiftStart,
            'end_time'         => $shiftEnd,
        ]);
    }

    /**
     * Attempt to fill every required-role slot for a single shift.
     *
     * For each required role:
     *  1. Filter candidates to those holding the role.
     *  2. Apply hard constraints (availability check).
     *  3. Score the remaining candidates with the fatigue cost function.
     *  4. Assign the top N (required_count) lowest-cost candidates.
     *  5. Persist each assignment and mirror it into $allAssignments so that
     *     overlapping-shift detection works immediately for the next shift.
     *
     * @param array{assigned: int, unfilled: int, warnings: int} $stats
     */
    private function fillShift(
        Shift             $shift,
        EloquentCollection $users,
        Collection        $allAssignments,
        Collection        $allAbsences,
        Carbon            $historyStart,
        Carbon            $startDate,
        array             &$trackedCounts,
        array             $availableSlots,
        int               $totalShiftCount,
        array             &$stats
    ): void {
        foreach ($shift->taskTemplate->requiredRoles as $role) {
            $slotsNeeded = (int) $role->pivot->required_count;
            // Existing assignments are the ones NOT deleted by clearUnlockedAssignments (i.e. locked ones).
            $slotsFilled = $shift->assignments->where('role_id', $role->id)->count();

            // Narrow the field to users who actually hold this role.
            $candidates = $users->filter(
                fn(User $u) => $u->roles->contains('id', $role->id)
            );

            $scored = [];

            foreach ($candidates as $user) {
                // Hard rule: Medics are completely disqualified from kitchen duties.
                if (str_contains($shift->taskTemplate->name, 'מטבח') && $user->roles->contains('name', 'חובש')) {
                    continue;
                }

                $userAssignments = $allAssignments->get($user->id, collect());
                $userAbsences    = $allAbsences->get($user->id, collect());

                // Compute rest hours once; shared by both the constraint check
                // and the fatigue cost function to avoid duplicate iteration.
                $restHours = $this->getRestHoursBefore($shift, $userAssignments);

                // Gate: reject candidates that violate any hard constraint.
                if (!$this->isAvailable($shift, $userAssignments, $userAbsences, $restHours)) {
                    continue;
                }

                // Use the in-memory tracked count — this is atomically
                // incremented after each assignment, so it's always accurate
                // even for shifts at the same start_time across different tasks.
                $currentWindowCount = $trackedCounts[$user->id] ?? 0;

                $cost = $this->calculateFatigueCost(
                    $shift, $userAssignments, $restHours, $historyStart
                );

                // =============================================================
                // Scoring Magnitude Hierarchy (strict — never mix tiers):
                //
                //   Tier 1 (Rest):    +100,000 if under-rested (< 8h rest)
                //   Tier 2 (Fairness): +10,000 per shift already assigned
                //   Tier 3 (Urgency):   -5,000 for partial-week soldiers
                //                       (only when 0 shifts AND fully rested)
                //
                // Pipeline result:
                //   Rested partial-week (0 shifts): ~  -5,000
                //   Rested full-week    (0 shifts): ~       0
                //   Soldier with work   (N shifts): ~ +N×10,000
                //   Under-rested soldier:           ~ +100,000
                // =============================================================

                // Tier 1 — Rest Window Penalty (most critical).
                // A soldier with less than 8h rest should almost never be picked
                // unless there are zero other options. This overrides everything.
                $hasRestPenalty = false;
                if ($restHours !== null && $restHours < 8.0) {
                    $cost += 100000;
                    $hasRestPenalty = true;
                }

                // Tier 1.5 — Logistical Transition Buffers.
                foreach ($userAbsences as $absence) {
                    $absStartStr = $absence->start_time->format('H:i:s');
                    $absEndStr   = $absence->end_time->format('H:i:s');

                    // 1. Departure Buffer (Hard Constraint)
                    // If leaving at 12:00, cannot work a shift ending at 12:00.
                    if ($absStartStr === '12:00:00' && $shift->end_time->eq($absence->start_time)) {
                        $cost += 100000;
                        $hasRestPenalty = true;
                    }

                    // 2. Arrival Buffer (Hard Constraint)
                    // If arriving at 12:00, cannot work a shift starting at 12:00.
                    if ($absEndStr === '12:00:00' && $shift->start_time->eq($absence->end_time)) {
                        $cost += 100000;
                        $hasRestPenalty = true;
                    }

                    // 3. Pre-Leave Night Shift (Soft Constraint)
                    // Discourage shifts starting between 00:00 and 08:00 on departure day.
                    if ($absStartStr === '12:00:00' && $absence->start_time->isSameDay($shift->start_time)) {
                        $startH = (int) $shift->start_time->format('G');
                        if ($startH >= 0 && $startH < 8) {
                            $cost += 10000;
                        }
                    }
                }

                // Tier 2 — General Fairness Penalty.
                $cost += ($currentWindowCount * 10000);

                // Tier 3 — Availability Urgency Bonus (least critical).
                // Only fires when: partial-week soldier, 0 shifts, fully rested.
                $userAvailable = $availableSlots[$user->id] ?? $totalShiftCount;
                if ($totalShiftCount > 0
                    && $userAvailable < $totalShiftCount
                    && $currentWindowCount === 0
                    && !$hasRestPenalty
                ) {
                    $cost -= 5000;
                }

                $scored[] = [
                    'user'               => $user,
                    'restHours'          => $restHours,
                    'cost'               => $cost,
                    'currentWindowCount' => $currentWindowCount,
                ];
            }

            // Shuffle to prevent alphabetical bias for users with exact same score.
            shuffle($scored);

            // Sort ascending: lowest current window count first, then lowest cost (most rested, least fatigued) wins.
            // usort is stable in PHP >= 8.0, so the shuffled order is preserved for ties.
            usort($scored, function($a, $b) {
                if ($a['currentWindowCount'] !== $b['currentWindowCount']) {
                    return $a['currentWindowCount'] <=> $b['currentWindowCount'];
                }
                return $a['cost'] <=> $b['cost'];
            });

            foreach ($scored as $candidate) {
                if ($slotsFilled >= $slotsNeeded) {
                    break;
                }

                // Warning: soldier is being assigned with the bare minimum rest (PRD §4).
                $hasWarning = $candidate['restHours'] !== null
                    && abs($candidate['restHours'] - self::MIN_REST_HOURS) < 0.01;

                // Persist to DB.
                $created = ShiftAssignment::create([
                    'shift_id'    => $shift->id,
                    'user_id'     => $candidate['user']->id,
                    'role_id'     => $role->id,
                    'is_locked'   => false,
                    'has_warning' => $hasWarning,
                ]);

                // Mirror into the in-memory map so subsequent shifts in this
                // loop correctly detect this new assignment as an overlap or
                // use it in rest-hour / fatigue calculations.
                $mirror = new ShiftAssignment([
                    'id'          => $created->id,
                    'shift_id'    => $shift->id,
                    'user_id'     => $candidate['user']->id,
                    'role_id'     => $role->id,
                    'is_locked'   => false,
                    'has_warning' => $hasWarning,
                ]);
                $mirror->setRelation('shift', $shift);
                $mirror->setRelation('role', $role);

                if (!$allAssignments->has($candidate['user']->id)) {
                    $allAssignments->put($candidate['user']->id, collect());
                }
                $allAssignments->get($candidate['user']->id)->push($mirror);

                // Atomically increment the tracked count — this is the key fix
                // that ensures subsequent shifts in this loop see the real count.
                $trackedCounts[$candidate['user']->id] = ($trackedCounts[$candidate['user']->id] ?? 0) + 1;

                $slotsFilled++;
                $stats['assigned']++;
                if ($hasWarning) {
                    $stats['warnings']++;
                }
            }

            // Log any slots we could not fill so an admin can handle them manually.
            $unfilled = $slotsNeeded - $slotsFilled;
            if ($unfilled > 0) {
                $stats['unfilled'] += $unfilled;
                Log::warning(sprintf(
                    '[Scheduler] Could not fill %d slot(s) for role "%s" '
                    . 'on shift #%d (%s → %s).',
                    $unfilled,
                    $role->name,
                    $shift->id,
                    $shift->start_time->toDateTimeString(),
                    $shift->end_time->toDateTimeString()
                ));
            }
        }
    }

    // =========================================================================
    // Hard Constraint Validation
    // =========================================================================

    /**
     * Returns true when the candidate passes ALL hard constraints for the given shift.
     *
     * Checks performed (PRD §4 Hard Constraints):
     *  1. No Absence record overlaps [shift.start_time, shift.end_time].
     *  2. No existing ShiftAssignment overlaps [shift.start_time, shift.end_time].
     *  3. Rest hours since last shift >= MIN_REST_HOURS (4 h), if a prior shift exists.
     *
     * Overlap is defined as strictly open-interval: touching endpoints are allowed
     * (a shift that ends at 08:00 does not overlap a shift that starts at 08:00).
     */
    private function isAvailable(
        Shift      $shift,
        Collection $userAssignments,
        Collection $userAbsences,
        ?float     $restHours
    ): bool {
        // 1. Absence overlap — off-base time blocks scheduling entirely (PRD §4).
        foreach ($userAbsences as $absence) {
            if ($this->timesOverlap(
                $absence->start_time, $absence->end_time,
                $shift->start_time,   $shift->end_time
            )) {
                return false;
            }
        }

        // 2. Shift overlap — a soldier cannot be in two places simultaneously.
        foreach ($userAssignments as $existing) {
            if ($this->timesOverlap(
                $existing->shift->start_time, $existing->shift->end_time,
                $shift->start_time,           $shift->end_time
            )) {
                return false;
            }
        }

        // 3. Minimum rest — only enforced when there is a known prior shift.
        //    Uses $restHours computed from raw timestamps, so cross-week
        //    boundaries (e.g. Saturday 23:00 → Sunday 02:00) are handled
        //    correctly without any week-reset logic (PRD §4, Role_Expertise.md).
        if ($restHours !== null && $restHours < self::MIN_REST_HOURS) {
            return false;
        }

        // 4. Daily cap — prevents over-scheduling on a single day.
        //    Counts how many shifts this soldier is already assigned to on the
        //    same calendar day as the candidate shift. If at the cap, skip.
        //    This is the key fix for the weekend-emptiness bug: without this,
        //    the greedy algorithm assigns the same soldiers repeatedly on Day 1
        //    (because they always have the lowest fatigue score early on),
        //    leaving no one with enough rest for Days 5-7 (Friday/Saturday).
        $shiftDate   = $shift->start_time->toDateString();
        $todayShifts = $userAssignments->filter(
            fn(ShiftAssignment $a) => $a->shift->start_time->toDateString() === $shiftDate
        )->count();

        if ($todayShifts >= self::MAX_SHIFTS_PER_DAY) {
            return false;
        }

        return true;
    }

    /**
     * Return the number of rest hours between the soldier's most recent prior
     * shift end and the candidate shift's start time.
     *
     * Returns null if the soldier has no prior assignments in the loaded window,
     * meaning no minimum-rest constraint applies.
     *
     * Arithmetic is performed on raw Unix timestamps (seconds since epoch) to
     * guarantee correctness across day, week, and timezone boundaries
     * (Role_Expertise.md §Time & Date Handling).
     */
    private function getRestHoursBefore(Shift $shift, Collection $userAssignments): ?float
    {
        $lastAssignment = $userAssignments
            ->filter(fn(ShiftAssignment $a) => $a->shift->end_time->lt($shift->start_time))
            ->sortByDesc(fn(ShiftAssignment $a) => $a->shift->end_time->timestamp)
            ->first();

        if ($lastAssignment === null) {
            return null;
        }

        return ($shift->start_time->timestamp - $lastAssignment->shift->end_time->timestamp) / 3600.0;
    }

    // =========================================================================
    // Soft Constraint — Fatigue Cost Function
    // =========================================================================

    /**
     * Calculate the fatigue cost for assigning a given user to a shift.
     *
     * Formula (PRD §4):
     *   Cost = (W1 × H_total) + (W2 × H_night) − (W3 × R_current)
     *
     * Where the rolling window covers the past HISTORY_DAYS (14) days only,
     * so long-ago shifts do not permanently penalise a soldier.
     *
     * An additional CONSECUTIVE_NIGHT_PENALTY is added when:
     *   - The candidate shift is a night shift, AND
     *   - The soldier's immediately preceding shift was also a night shift.
     * This prevents the same soldier from being assigned night after night (PRD §4).
     *
     * Lower cost = better candidate (assign first).
     */
    private function calculateFatigueCost(
        Shift      $shift,
        Collection $userAssignments,
        ?float     $restHours,
        Carbon     $historyStart
    ): float {
        // Only assignments within the 14-day rolling window count toward fatigue.
        $windowAssignments = $userAssignments->filter(
            fn(ShiftAssignment $a) => $a->shift->start_time->gte($historyStart)
        );

        // H_total — sum of all shift durations in the window.
        $hTotal = $windowAssignments->sum(
            fn(ShiftAssignment $a) =>
                ($a->shift->end_time->timestamp - $a->shift->start_time->timestamp) / 3600.0
        );

        // H_night — sum of night-window hours in the same period.
        $hNight = $windowAssignments->sum(
            fn(ShiftAssignment $a) =>
                $this->calculateNightHours($a->shift->start_time, $a->shift->end_time)
        );

        // R_current — treat null (no prior shift) as 0 for scoring purposes.
        $rCurrent = $restHours ?? 0.0;

        $cost = (self::W1 * $hTotal)
              + (self::W2 * $hNight)
              - (self::W3 * $rCurrent);

        // Consecutive night-shift penalty (PRD §4).
        $lastAssignment = $userAssignments
            ->filter(fn(ShiftAssignment $a) => $a->shift->end_time->lte($shift->start_time))
            ->sortByDesc(fn(ShiftAssignment $a) => $a->shift->end_time->timestamp)
            ->first();

        if ($lastAssignment !== null) {
            $lastIsNight    = $this->isNightShift($lastAssignment->shift->start_time, $lastAssignment->shift->end_time);
            $currentIsNight = $this->isNightShift($shift->start_time, $shift->end_time);

            if ($lastIsNight && $currentIsNight) {
                $cost += self::CONSECUTIVE_NIGHT_PENALTY;
            }
        }

        return $cost;
    }

    // =========================================================================
    // Night-Window Helpers
    // =========================================================================

    /**
     * Calculate the exact number of hours within the night window (22:00–06:00)
     * for a shift spanning [$start, $end].
     *
     * Each calendar day overlapped by the shift contributes two potential
     * night segments:
     *   • Morning: 00:00 – 06:00  (tail of the previous evening)
     *   • Evening: 22:00 – 24:00  (head of the next morning)
     *
     * Overlap is computed geometrically via Unix timestamps, not string parsing,
     * so DST transitions and cross-midnight shifts are handled correctly.
     */
    private function calculateNightHours(Carbon $start, Carbon $end): float
    {
        $nightHours = 0.0;

        $day    = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($day->lte($endDay)) {
            // Morning night segment: [day 00:00, day 06:00]
            $nightHours += $this->overlapHours(
                $start, $end,
                $day->copy(),
                $day->copy()->setHour(self::NIGHT_END_HOUR)->setMinute(0)->setSecond(0)
            );

            // Evening night segment: [day 22:00, (day+1) 00:00]
            $nightHours += $this->overlapHours(
                $start, $end,
                $day->copy()->setHour(self::NIGHT_START_HOUR)->setMinute(0)->setSecond(0),
                $day->copy()->addDay()->startOfDay()
            );

            $day->addDay();
        }

        return $nightHours;
    }

    /**
     * Returns true if any portion of the shift falls within the night window.
     */
    private function isNightShift(Carbon $start, Carbon $end): bool
    {
        return $this->calculateNightHours($start, $end) > 0.0;
    }

    // =========================================================================
    // General Utility Helpers
    // =========================================================================

    /**
     * Compute the overlap in hours between two time ranges.
     * Returns 0.0 if they do not overlap.
     */
    private function overlapHours(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): float
    {
        $overlapStart = max($aStart->timestamp, $bStart->timestamp);
        $overlapEnd   = min($aEnd->timestamp,   $bEnd->timestamp);

        return max(0.0, ($overlapEnd - $overlapStart) / 3600.0);
    }

    /**
     * Returns true if two time ranges overlap (strict open-interval check).
     *
     * Touching endpoints (e.g. aEnd === bStart) are NOT considered an overlap,
     * allowing back-to-back shifts to be assigned to different soldiers normally.
     *
     * Uses Carbon's comparison methods on full DateTime objects, guaranteeing
     * correctness across day and week boundaries (Role_Expertise.md).
     */
    private function timesOverlap(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): bool
    {
        return $aStart->lt($bEnd) && $aEnd->gt($bStart);
    }

    // =========================================================================
    // Data Loaders — Single Bulk Queries (N+1 Prevention)
    // =========================================================================

    /**
     * Load all active (non-soft-deleted) users with their roles eager-loaded.
     * One query; no additional queries are fired inside the scheduling loop.
     */
    private function loadUsers(): EloquentCollection
    {
        return User::with('roles')->get();
    }

    /**
     * Load all ShiftAssignments (with their Shifts and Roles eager-loaded) whose
     * shift.start_time falls within [historyStart, endDate], grouped by user_id.
     *
     * Called AFTER clearUnlockedAssignments, so this collection contains:
     *   • Historical assignments (prior 14 days) — all locked/completed.
     *   • Any locked assignments inside the scheduling window.
     *
     * Grouped result: Collection<int userId, Collection<ShiftAssignment>>
     */
    private function loadAssignments(Carbon $historyStart, Carbon $endDate): Collection
    {
        return ShiftAssignment::with(['shift', 'role'])
            ->whereHas(
                'shift',
                fn($q) => $q->where('start_time', '>=', $historyStart)
                            ->where('start_time', '<=', $endDate)
            )
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Load all Absence records that overlap the window [historyStart, endDate],
     * grouped by user_id.
     *
     * Overlap condition: absence.start_time < windowEnd AND absence.end_time > windowStart
     * (correct range-intersection query; both sides of the window are constrained).
     *
     * Grouped result: Collection<int userId, Collection<Absence>>
     */
    private function loadAbsences(Carbon $historyStart, Carbon $endDate): Collection
    {
        return Absence::where('start_time', '<', $endDate)
            ->where('end_time', '>', $historyStart)
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Delete all unlocked ShiftAssignments whose Shift falls within [startDate, endDate].
     *
     * Locked assignments represent moments frozen in time by an admin action
     * (PRD §5.B — Live Updates & Cascading Recalculation) and must not be touched.
     */
    private function clearUnlockedAssignments(Carbon $startDate, Carbon $endDate, ?Carbon $cutoffDate = null): void
    {
        // When a cutoff date is provided (mid-week regeneration), only delete
        // unlocked assignments whose shift starts ON or AFTER the cutoff.
        // Everything before the cutoff is historical and must not be touched.
        $effectiveStart = $cutoffDate ?? $startDate;

        ShiftAssignment::whereHas(
            'shift',
            fn($q) => $q->whereBetween('start_time', [$effectiveStart, $endDate])
        )
        ->where('is_locked', false)
        ->delete();
    }
}
