<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Collection;

class WorkloadController extends Controller
{
    private const W1 = 1.0;
    private const W2 = 1.5;

    public function index(Request $request): View
    {
        // Get dates from request or default to last 14 days
        $startDate = $request->has('start_date')
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : Carbon::now()->subDays(14)->startOfDay();

        $endDate = $request->has('end_date')
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();
            
        // For currently on base calculations, we still use the exact real-time 'now'
        $now = Carbon::now();

        // Calculate total hours in the selected window for rest calculation
        $windowHours = max(0, $endDate->diffInHours($startDate));

        $users = User::with(['shiftAssignments.shift', 'roles', 'absences'])
            ->whereNull('deleted_at')
            ->get();

        $stats = $users->map(function ($user) use ($startDate, $endDate, $now, $windowHours) {
            $windowAssignments = $user->shiftAssignments->filter(
                fn(ShiftAssignment $a) => $a->shift->start_time->gte($startDate) && $a->shift->start_time->lte($endDate)
            );

            $totalShifts = $windowAssignments->count();

            $hTotal = $windowAssignments->sum(
                fn(ShiftAssignment $a) => ($a->shift->end_time->timestamp - $a->shift->start_time->timestamp) / 3600.0
            );

            $hNight = $windowAssignments->sum(
                fn(ShiftAssignment $a) => $this->calculateNightHours($a->shift->start_time, $a->shift->end_time)
            );

            // Rest hours = Total hours in the window minus hours worked
            $restHours = $windowHours - $hTotal;
            
            // Fatigue score mimicking GenerateScheduleService
            $fatigueScore = (self::W1 * $hTotal) + (self::W2 * $hNight);

            // Extract cohort from absence reason (e.g. "סבב יציאות - קוהורטה 1")
            $cohort = 'סגל קבוע / מפקדים';
            foreach ($user->absences as $abs) {
                if (preg_match('/קוהורטה\s+(\d)/u', $abs->reason, $m)) {
                    $cNum = (int)$m[1];
                    $cLetters = [1 => "א'", 2 => "ב'", 3 => "ג'", 4 => "ד'"];
                    $cohort = 'קבוצת יציאה ' . ($cLetters[$cNum] ?? $cNum);
                    break;
                }
            }

            // Is the user on base RIGHT NOW?
            $isOnBaseNow = !$user->absences->contains(function ($abs) use ($now) {
                return $abs->start_time->lte($now) && $abs->end_time->gte($now);
            });

            return [
                'name'              => $user->name,
                'roles'             => $user->roles->pluck('name')->toArray(),
                'cohort'            => $cohort,
                'is_on_base_now'    => $isOnBaseNow,
                'total_shifts'      => $totalShifts,
                'total_hours'       => $hTotal,
                'total_night_hours' => $hNight,
                'rest_hours'        => $restHours,
                'fatigue_score'     => $fatigueScore,
            ];
        })->sortByDesc('fatigue_score')->values();

        // ── 1. Fairness Score (Standard Deviation of Total Hours) ───────────
        $hoursArray = $stats->pluck('total_hours')->toArray();
        $avgHours   = count($hoursArray) > 0 ? array_sum($hoursArray) / count($hoursArray) : 0;
        
        $variance = 0;
        foreach ($hoursArray as $h) {
            $variance += pow($h - $avgHours, 2);
        }
        $stdDev = count($hoursArray) > 0 ? sqrt($variance / count($hoursArray)) : 0;
        // Formula: max(0, 100 - (stdDev * 2))
        $fairnessScore = max(0, min(100, 100 - ($stdDev * 2)));

        // ── 2. Top 5 Freshest Soldiers (On base right now, lowest shifts) ───
        $excludedRoles = ['קצין ניהול', 'קצין תורן', 'מ"פ', 'סמ"פ'];
        
        $freshestUsers = $stats->where('is_on_base_now', true)
            ->filter(function ($stat) use ($excludedRoles) {
                $hasExcludedRole = count(array_intersect($stat['roles'], $excludedRoles)) > 0;
                $hasExcludedName = in_array($stat['name'], $excludedRoles);
                return !$hasExcludedRole && !$hasExcludedName;
            })
            ->sortBy('total_shifts')
            ->take(5)
            ->values();

        // ── 3. Role Averages ────────────────────────────────────────────────
        $roleSums = [];
        $roleCounts = [];
        foreach ($stats as $stat) {
            foreach ($stat['roles'] as $roleName) {
                $roleSums[$roleName] = ($roleSums[$roleName] ?? 0) + $stat['total_hours'];
                $roleCounts[$roleName] = ($roleCounts[$roleName] ?? 0) + 1;
            }
        }
        $roleAverages = [];
        foreach ($roleSums as $role => $sum) {
            $roleAverages[$role] = round($sum / $roleCounts[$role], 1);
        }
        arsort($roleAverages);

        // ── 4. Cohort Averages ──────────────────────────────────────────────
        $cohortSums = [];
        $cohortCounts = [];
        foreach ($stats as $stat) {
            $c = $stat['cohort'];
            $cohortSums[$c] = ($cohortSums[$c] ?? 0) + $stat['total_hours'];
            $cohortCounts[$c] = ($cohortCounts[$c] ?? 0) + 1;
        }
        $cohortAverages = [];
        foreach ($cohortSums as $c => $sum) {
            $cohortAverages[$c] = round($sum / $cohortCounts[$c], 1);
        }
        ksort($cohortAverages);

        return view('workload.index', compact('stats', 'fairnessScore', 'freshestUsers', 'roleAverages', 'cohortAverages', 'startDate', 'endDate'));
    }

    private function calculateNightHours(Carbon $start, Carbon $end): float
    {
        $nightHours = 0.0;
        $day = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($day->lte($endDay)) {
            // Morning night segment: [day 00:00, day 06:00]
            $nightHours += $this->overlapHours(
                $start, $end,
                $day->copy(),
                $day->copy()->setHour(6)->setMinute(0)->setSecond(0)
            );

            // Evening night segment: [day 22:00, (day+1) 00:00]
            $nightHours += $this->overlapHours(
                $start, $end,
                $day->copy()->setHour(22)->setMinute(0)->setSecond(0),
                $day->copy()->addDay()->startOfDay()
            );

            $day->addDay();
        }

        return $nightHours;
    }

    private function overlapHours(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): float
    {
        $overlapStart = max($aStart->timestamp, $bStart->timestamp);
        $overlapEnd   = min($aEnd->timestamp,   $bEnd->timestamp);

        return max(0.0, ($overlapEnd - $overlapStart) / 3600.0);
    }
}
