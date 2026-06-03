<?php

// app/Http/Controllers/ShiftController.php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\User;
use App\Services\GenerateScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * ShiftController — Skinny controller per Role_Expertise.md.
 *
 * Responsibilities:
 *  - Retrieve HTTP input / resolve dates.
 *  - Delegate all data shaping and business logic elsewhere.
 *  - Return views or redirects.
 *
 * Zero business logic lives here; scheduling is handled by GenerateScheduleService.
 */
class ShiftController extends Controller
{
    /**
     * Inject the scheduling service via Laravel's IoC container.
     */
    public function __construct(private readonly GenerateScheduleService $scheduler)
    {
    }

    /**
     * Display the current week's schedule as a single unified master table.
     *
     * Data is shaped into a unified time-slot grid (one row per unique
     * start_time, one column per day) so the Blade template stays clean
     * and logic-free.
     *
     * Eager loading strategy — one batch of queries, zero N+1 inside the view:
     *   Shift → taskTemplate
     *   Shift → assignments → user
     *   Shift → assignments → role
     */
    public function index(Request $request): View
    {
        // ── Date window — supports ?start_date=YYYY-MM-DD for week navigation ──
        $weekStart = $request->has('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfWeek(Carbon::SUNDAY)->startOfDay()
            : Carbon::now()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(7);

        // Seven Carbon dates: Sunday (index 0) through Saturday (index 6).
        $days = collect(range(0, 6))
            ->map(fn(int $i): Carbon => $weekStart->copy()->addDays($i));

        // ── Single eager-loaded query ───────────────────────────────────────────
        /** @var EloquentCollection<Shift> $rawShifts */
        $rawShifts = Shift::with([
                'taskTemplate' => fn($q) => $q->withTrashed()->with('requiredRoles'),
                'assignments.user.roles',
                'assignments.role',
            ])
            ->where('start_time', '>=', $weekStart)
            ->where('start_time', '<',  $weekEnd)
            ->orderBy('start_time')
            ->get();

        // ── Filter out ghost shifts ─────────────────────────────────────────────
        // Hide shifts if their template was deleted AND no one is assigned.
        $rawShifts = $rawShifts->reject(function (Shift $shift) {
            return $shift->taskTemplate?->trashed() && $shift->assignments->isEmpty();
        });

        // ── Build the task-based swimlane grid for the Blade view ─────────────
        $grid = $this->buildTaskSwimlaneGrid($rawShifts);

        // ── Extract task names (the rows of our grid) ───────────────────────────
        $taskNames = $grid->keys();

        // ── Summary stats for the header bar ───────────────────────────────────
        $totalShifts   = $rawShifts->count();
        $requiredSlots = $rawShifts->sum(function (Shift $shift) {
            if (!$shift->taskTemplate) {
                return 0;
            }
            return $shift->taskTemplate->requiredRoles->sum(fn($role) => (int)$role->pivot->required_count);
        });
        $filledSlots   = $rawShifts->sum(fn(Shift $s) => $s->assignments->count());
        $missingSlots  = $requiredSlots - $filledSlots;

        $stats = [
            'total_shifts'   => $totalShifts,
            'required_slots' => $requiredSlots,
            'filled_slots'   => $filledSlots,
            'missing_slots'  => $missingSlots,
        ];

        // ── Fetch all users for the override modal dropdown ──────────────────────
        $allUsers = User::with(['roles', 'absences'])->orderBy('name')->get();
        $usersByRole = collect();
        foreach ($allUsers as $user) {
            foreach ($user->roles as $role) {
                if (!$usersByRole->has($role->id)) {
                    $usersByRole->put($role->id, collect());
                }
                $usersByRole->get($role->id)->push($user);
            }
        }

        // ── Compute navigation dates ────────────────────────────────────────────
        $prevWeekStart = $weekStart->copy()->subDays(7);
        $nextWeekStart = $weekStart->copy()->addDays(7);
        $currentWeekStart = Carbon::now()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $isCurrentWeek = $weekStart->eq($currentWeekStart);

        return view('shifts.index', compact('grid', 'taskNames', 'days', 'weekStart', 'stats', 'usersByRole', 'allUsers', 'prevWeekStart', 'nextWeekStart', 'isCurrentWeek'));
    }

    /**
     * Trigger schedule generation for the current week, then redirect.
     *
     * Uses Post/Redirect/Get pattern to prevent duplicate form submissions.
     */
    public function generate(Request $request): RedirectResponse
    {
        // ── Determine target week from form input ───────────────────────────
        $weekStart = $request->has('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfWeek(Carbon::SUNDAY)->startOfDay()
            : Carbon::now()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(7);

        // ── Mid-week regeneration: compute cutoff date ──────────────────────
        $cutoffDate = null;
        $regenerateFrom = $request->input('regenerate_from', 'all');

        if ($regenerateFrom !== 'all' && is_numeric($regenerateFrom)) {
            $dayIndex   = (int) $regenerateFrom;      // 0=Sunday … 6=Saturday
            $cutoffDate = $weekStart->copy()->addDays($dayIndex);
        }

        $stats = $this->scheduler->generate($weekStart, $weekEnd, $cutoffDate);

        // ── Build a descriptive flash message ───────────────────────────────
        $hebrewDays = [0 => 'ראשון', 1 => 'שני', 2 => 'שלישי', 3 => 'רביעי', 4 => 'חמישי', 5 => 'שישי', 6 => 'שבת'];
        $fromLabel  = $cutoffDate ? 'מיום ' . $hebrewDays[(int) $regenerateFrom] : 'כל השבוע';

        $message = sprintf(
            'הלוח חולל בהצלחה (%s)! סה"כ משמרות: %d | תקנים נדרשים: %d | תקנים שאוישו: %d | חורים: %d',
            $fromLabel,
            $stats['total_shifts'],
            $stats['required_slots'],
            $stats['filled_slots'],
            $stats['missing_slots']
        );

        return redirect()->route('shifts.index', ['start_date' => $weekStart->toDateString()])->with('success', $message);
    }

    // =========================================================================
    // Private helpers (data shaping — belongs in controller, not service)
    // =========================================================================

    /**
     * Build a task-based swimlane grid: [TaskName][DateString] => Collection of Shift models
     *
     * Key 1: Task Name (e.g., חמ"ל)
     * Key 2: Date string (e.g., "2026-05-24")
     * Value: Collection of Shift models for that task on that date, sorted chronologically.
     */
    private function buildTaskSwimlaneGrid(EloquentCollection $rawShifts): Collection
    {
        $grouped = $rawShifts->groupBy(
            fn(Shift $s) => $s->taskTemplate?->name ?? 'משימה שנמחקה'
        );

        // Sort the task rows so 24_7 tasks are first
        $sortedTasks = $grouped->sortBy(function ($shiftsForTask) {
            $firstShift = $shiftsForTask->first();
            return match ($firstShift->taskTemplate?->schedule_type ?? '24_7') {
                '24_7' => 0,
                'daily' => 1,
                'specific_days' => 2,
                'one_off' => 3,
                default => 4,
            };
        });

        return $sortedTasks->map(function ($shiftsForTask) {
            return $shiftsForTask->groupBy(
                fn(Shift $s) => $s->start_time->toDateString()
            )->map(function ($shiftsInCell) {
                return $shiftsInCell->sortBy('start_time')->values();
            });
        });
    }
}
