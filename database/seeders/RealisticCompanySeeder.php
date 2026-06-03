<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RealisticCompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Clear existing data
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        \App\Models\ShiftAssignment::truncate();
        \App\Models\Shift::truncate();
        \App\Models\Absence::truncate();
        \Illuminate\Support\Facades\DB::table('task_template_role')->truncate();
        \App\Models\TaskTemplate::truncate();
        \Illuminate\Support\Facades\DB::table('role_user')->truncate();
        \App\Models\User::truncate();
        \App\Models\Role::truncate();
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        // 2. Create Roles
        $roles = [
            'מפקד' => \App\Models\Role::create(['name' => 'מפקד']),
            'לוחם' => \App\Models\Role::create(['name' => 'לוחם']),
            'חובש' => \App\Models\Role::create(['name' => 'חובש']),
            'נהג' => \App\Models\Role::create(['name' => 'נהג']),
            'לוחם חפ"ק' => \App\Models\Role::create(['name' => 'לוחם חפ"ק']),
            'נהג חפ"ק' => \App\Models\Role::create(['name' => 'נהג חפ"ק']),
        ];

        // 3. Create Admin User
        $admin = \App\Models\User::create([
            'name' => 'קצין ניהול',
            'email' => 'admin@miluim.test',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'is_admin' => true,
        ]);
        // Admin gets all roles just in case, or none. Let's give no roles so they aren't scheduled.

        // 4. Generate 86 Soldiers with Israeli names
        $firstNames = ['אבי', 'דוד', 'יוסי', 'משה', 'חיים', 'רועי', 'עומר', 'עמית', 'איתי', 'נועם', 'אריאל', 'דניאל', 'אורי', 'יהונתן', 'איתן', 'יובל', 'ליאור', 'גיא', 'תומר', 'נדב', 'עידן', 'אלעד', 'מתן', 'שי', 'שחר', 'אור', 'ניב', 'ירון', 'ארז', 'אלון', 'גלעד', 'עוז', 'רון', 'שגיא', 'טל', 'עדו', 'יאיר', 'אסף', 'אייל', 'ברק', 'גל', 'זיו', 'חן', 'יניב', 'לירון', 'מאור', 'ניר', 'עדי', 'צחי', 'רונן', 'שלומי'];
        $lastNames = ['כהן', 'לוי', 'מזרחי', 'פרץ', 'ביטון', 'דהן', 'אברהם', 'פרידמן', 'מלכה', 'אזולאי', 'כץ', 'יוסף', 'דוד', 'עמר', 'אוחיון', 'חדד', 'גבאי', 'בן דוד', 'אדרי', 'לוין', 'טסה', 'סגרון', 'אלבז', 'יצחק', 'ברקוביץ', 'שושן', 'חזן', 'סויסה', 'אליהו', 'גולן', 'שורץ', 'בר', 'אטיאס', 'שפירא', 'אברגיל', 'קליין', 'הרוש', 'ששון', 'עובדיה', 'שלום', 'רובין', 'צברי', 'אוחנה', 'קדוש', 'לוריא', 'נחום', 'אשכנזי', 'לוגסי', 'ימיני', 'שרעבי'];

        $soldiers = [];
        for ($i = 0; $i < 86; $i++) {
            $name = $firstNames[array_rand($firstNames)] . ' ' . $lastNames[array_rand($lastNames)];
            $soldiers[] = \App\Models\User::create([
                'name' => $name,
                'is_admin' => false,
            ]);
        }

        // 5. Distribute Roles
        // ~10 מפקדים
        for ($i = 0; $i < 10; $i++) {
            $soldiers[$i]->roles()->attach([$roles['מפקד']->id, $roles['לוחם']->id]);
        }
        // ~8 חובשים
        for ($i = 10; $i < 18; $i++) {
            $soldiers[$i]->roles()->attach([$roles['חובש']->id, $roles['לוחם']->id]);
        }
        // ~12 נהגים
        for ($i = 18; $i < 30; $i++) {
            $soldiers[$i]->roles()->attach([$roles['נהג']->id]);
        }
        // ~4 לוחמי חפ"ק
        for ($i = 30; $i < 34; $i++) {
            $soldiers[$i]->roles()->attach([$roles['לוחם חפ"ק']->id]);
        }
        // ~2 נהגי חפ"ק
        for ($i = 34; $i < 36; $i++) {
            $soldiers[$i]->roles()->attach([$roles['נהג חפ"ק']->id]);
        }
        // The rest (50) 'לוחם'
        for ($i = 36; $i < 86; $i++) {
            $soldiers[$i]->roles()->attach([$roles['לוחם']->id]);
        }

        // 6. Generate Task Templates
        $tasks = [
            [
                'name' => 'ש"ג',
                'schedule_type' => '24_7',
                'duration_minutes' => 4 * 60,
                'roles' => [$roles['לוחם']->id => 1]
            ],
            [
                'name' => 'תפוז',
                'schedule_type' => '24_7',
                'duration_minutes' => 4 * 60,
                'roles' => [$roles['לוחם']->id => 1]
            ],
            [
                'name' => 'סיור',
                'schedule_type' => '24_7',
                'duration_minutes' => 8 * 60,
                'roles' => [$roles['מפקד']->id => 1, $roles['נהג']->id => 1, $roles['לוחם']->id => 2]
            ],
            [
                'name' => 'כיתת כוננות',
                'schedule_type' => '24_7',
                'duration_minutes' => 8 * 60,
                'roles' => [$roles['מפקד']->id => 1, $roles['נהג']->id => 1, $roles['לוחם']->id => 2]
            ],
            [
                'name' => 'תורנות מטבח',
                'schedule_type' => 'daily',
                'start_time' => '08:00',
                'duration_minutes' => 12 * 60,
                'roles' => [$roles['לוחם']->id => 2]
            ],
            [
                'name' => 'עובד רס"פ',
                'schedule_type' => 'daily',
                'start_time' => '08:00',
                'duration_minutes' => 12 * 60,
                'roles' => [$roles['לוחם']->id => 1]
            ],
            [
                'name' => 'חפ"ק מ"פ & חפ"ק סמ"פ',
                'schedule_type' => 'daily',
                'start_time' => '08:00',
                'duration_minutes' => 12 * 60,
                'roles' => [$roles['נהג חפ"ק']->id => 1, $roles['לוחם חפ"ק']->id => 2]
            ],
        ];

        foreach ($tasks as $taskData) {
            $template = \App\Models\TaskTemplate::create([
                'name' => $taskData['name'],
                'schedule_type' => $taskData['schedule_type'],
                'duration_minutes' => $taskData['duration_minutes'],
                'start_time' => $taskData['start_time'] ?? null,
            ]);

            $pivotData = [];
            foreach ($taskData['roles'] as $roleId => $count) {
                $pivotData[$roleId] = ['required_count' => $count];
            }
            $template->requiredRoles()->attach($pivotData);
        }

        // =====================================================================
        // 7. Rolling 11-4 Leave Rotation (סבב יציאות מילואים)
        //
        // 21-day window starting from this week's Sunday.
        // 86 soldiers distributed into 4 staggered cohorts.
        // Commanders (indices 0-9, role=מפקד) are EXCLUDED from leave
        // to ensure leadership is always present on base.
        // =====================================================================
        $startDate = \Carbon\Carbon::now()->startOfWeek(\Carbon\Carbon::SUNDAY)->startOfDay();

        // Define each cohort's "home" leave windows.
        // Day 0 is Week 1 Sunday. 
        // Leaves are specified by start_day, end_day, and precise times (H, m, s).
        $cohortLeaves = [
            // Cohort 1 (Week 1 Mid-Week Leave)
            // Leaves: Wed W1 @ 12:00 -> Returns: Sun W2 @ 12:00
            // Second Leave: Wed W3 @ 12:00 -> Returns: Sat W3 @ 23:59:59
            0 => [
                ['start_day' => 3, 'start_time' => [12, 0, 0], 'end_day' => 7, 'end_time' => [12, 0, 0]],
                ['start_day' => 17, 'start_time' => [12, 0, 0], 'end_day' => 20, 'end_time' => [23, 59, 59]],
            ],
            // Cohort 2 (Week 2 Mid-Week Leave)
            // Leaves: Wed W2 @ 12:00 -> Returns: Sun W3 @ 12:00
            1 => [
                ['start_day' => 10, 'start_time' => [12, 0, 0], 'end_day' => 14, 'end_time' => [12, 0, 0]],
            ],
            // Cohort 3 (Week 2 Sunday Leave)
            // Leaves: Sun W2 @ 12:00 -> Returns: Thu W2 @ 12:00
            2 => [
                ['start_day' => 7, 'start_time' => [12, 0, 0], 'end_day' => 11, 'end_time' => [12, 0, 0]],
            ],
            // Cohort 4 (Week 3 Sunday Leave)
            // Leaves: Sun W3 @ 12:00 -> Returns: Thu W3 @ 12:00
            3 => [
                ['start_day' => 14, 'start_time' => [12, 0, 0], 'end_day' => 18, 'end_time' => [12, 0, 0]],
            ],
        ];

        // Non-commander soldiers start at index 10 (indices 0-9 are מפקדים).
        $leaveEligible = array_slice($soldiers, 10);
        $cohortCounter = 0;

        foreach ($leaveEligible as $soldier) {
            $cohortIndex = $cohortCounter % 4;
            $leaves = $cohortLeaves[$cohortIndex];

            foreach ($leaves as $leave) {
                $absenceStart = $startDate->copy()->addDays($leave['start_day'])
                    ->setTime($leave['start_time'][0], $leave['start_time'][1], $leave['start_time'][2]);
                    
                $absenceEnd = $startDate->copy()->addDays($leave['end_day'])
                    ->setTime($leave['end_time'][0], $leave['end_time'][1], $leave['end_time'][2]);

                \App\Models\Absence::create([
                    'user_id'    => $soldier->id,
                    'start_time' => $absenceStart,
                    'end_time'   => $absenceEnd,
                    'reason'     => 'סבב יציאות - קוהורטה ' . ($cohortIndex + 1),
                ]);
            }

            $cohortCounter++;
        }
    }
}
