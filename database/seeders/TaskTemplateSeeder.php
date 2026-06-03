<?php

// database/seeders/TaskTemplateSeeder.php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Shift;
use App\Models\TaskTemplate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TaskTemplateSeeder extends Seeder
{
    /**
     * Seed three realistic military task templates and generate concrete
     * Shift instances for a 7-day testing window starting tomorrow.
     *
     * Templates:
     *  1. חמ"ל / כוננות  — Recurring, 8-hour blocks, 24/7.
     *                       Requires: 1 מפקד + 1 חובש + 2 לוחמים.
     *
     *  2. שמירה בשער      — Recurring, 4-hour blocks, 24/7.
     *                       Requires: 2 לוחמים.
     *
     *  3. סיור הפתעה      — Non-recurring, single instance next Tuesday 08:00–11:30.
     *                       Requires: 1 מפקד + 2 לוחמים.
     *
     * All date/time operations use Carbon strictly (Role_Expertise.md).
     * All DB writes are wrapped in a single transaction (Role_Expertise.md).
     */
    public function run(): void
    {
        // Load roles in one query; keyed by Hebrew name for readability below.
        $roles = Role::whereIn('name', ['מפקד', 'חובש', 'לוחם'])->get()->keyBy('name');

        $commander = $roles['מפקד'];
        $medic     = $roles['חובש'];
        $fighter   = $roles['לוחם'];

        // Seed shifts beginning at the start of the CURRENT week (Sunday) so that
        // the weekly schedule view always has shifts across all 7 visible days.
        // Creating 14 days guarantees coverage even if the seeder is run mid-week.
        $windowStart = Carbon::now()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $windowEnd   = $windowStart->copy()->addDays(14);

        DB::transaction(function () use ($commander, $medic, $fighter, $windowStart, $windowEnd): void {

            // ================================================================
            // 1. חמ"ל / כוננות — HQ Standby (8-hour blocks, recurring)
            // ================================================================
            $hamal = TaskTemplate::firstOrCreate(
                ['name' => 'חמ"ל / כוננות'],
                [
                    'duration_minutes' => 480,   // 8 hours
                    'is_recurring'     => true,
                ]
            );

            // Required roles: 1 Commander, 1 Medic, 2 Fighters per shift.
            $hamal->requiredRoles()->syncWithoutDetaching([
                $commander->id => ['required_count' => 1],
                $medic->id     => ['required_count' => 1],
                $fighter->id   => ['required_count' => 2],
            ]);

            // Generate three 8-hour blocks per day for 7 days (21 shifts total).
            $this->generateDailyBlocks($hamal->id, $windowStart, $windowEnd, 8);

            // ================================================================
            // 2. שמירה בשער — Gate Guard (4-hour blocks, recurring)
            // ================================================================
            $guard = TaskTemplate::firstOrCreate(
                ['name' => 'שמירה בשער'],
                [
                    'duration_minutes' => 240,   // 4 hours
                    'is_recurring'     => true,
                ]
            );

            // Required roles: 2 Fighters per shift.
            $guard->requiredRoles()->syncWithoutDetaching([
                $fighter->id => ['required_count' => 2],
            ]);

            // Generate six 4-hour blocks per day for 7 days (42 shifts total).
            $this->generateDailyBlocks($guard->id, $windowStart, $windowEnd, 4);

            // ================================================================
            // 3. סיור הפתעה — Surprise Patrol (one-off)
            // ================================================================
            $patrol = TaskTemplate::firstOrCreate(
                ['name' => 'סיור הפתעה'],
                [
                    'duration_minutes' => 210,   // 3.5 hours (08:00–11:30)
                    'is_recurring'     => false,
                ]
            );

            // Required roles: 1 Commander + 2 Fighters.
            $patrol->requiredRoles()->syncWithoutDetaching([
                $commander->id => ['required_count' => 1],
                $fighter->id   => ['required_count' => 2],
            ]);

            // Single instance: next Tuesday 08:00 – 11:30.
            $nextTuesday = Carbon::now()->next(Carbon::TUESDAY)->setHour(8)->setMinute(0)->setSecond(0);
            Shift::firstOrCreate(
                [
                    'task_template_id' => $patrol->id,
                    'start_time'       => $nextTuesday,
                ],
                [
                    'end_time' => $nextTuesday->copy()->addMinutes(210),
                ]
            );
        });
    }

    // =========================================================================
    // Helper — Generate Fixed-Block Shifts for a Day Range
    // =========================================================================

    /**
     * Create evenly-spaced shift blocks of $blockHours hours per day
     * for every day in [startDate, endDate).
     *
     * Example: blockHours=8 → blocks at 00:00, 08:00, 16:00 per day.
     * Example: blockHours=4 → blocks at 00:00, 04:00, 08:00, 12:00, 16:00, 20:00 per day.
     *
     * Uses firstOrCreate so the seeder is safe to re-run without duplicating shifts.
     */
    private function generateDailyBlocks(
        int    $taskTemplateId,
        Carbon $startDate,
        Carbon $endDate,
        int    $blockHours
    ): void {
        $blocksPerDay  = intdiv(24, $blockHours);
        $day           = $startDate->copy();

        while ($day->lt($endDate)) {
            for ($block = 0; $block < $blocksPerDay; $block++) {
                $shiftStart = $day->copy()->addHours($block * $blockHours);
                $shiftEnd   = $shiftStart->copy()->addHours($blockHours);

                Shift::firstOrCreate(
                    [
                        'task_template_id' => $taskTemplateId,
                        'start_time'       => $shiftStart,
                    ],
                    [
                        'end_time' => $shiftEnd,
                    ]
                );
            }

            $day->addDay();
        }
    }
}
