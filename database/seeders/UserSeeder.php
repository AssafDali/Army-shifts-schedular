<?php

// database/seeders/UserSeeder.php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 18 test soldiers with realistic Hebrew names.
     *
     * Role distribution:
     *  - 3 Commanders  (מפקד)  — two of whom also hold a second role
     *  - 3 Medics      (חובש)  — one of whom is also a Fighter
     *  - 12 Fighters   (לוחם)
     *
     * Also creates one admin (officer) account for system access.
     *
     * Each user's role assignments are attached via the role_user pivot
     * using the explicit Eloquent belongsToMany relationship.
     */
    public function run(): void
    {
        // ----------------------------------------------------------------
        // Load roles by name (RoleSeeder must run first).
        // A single query with all three roles prevents N+1 in the loop.
        // ----------------------------------------------------------------
        $roles = Role::whereIn('name', ['מפקד', 'חובש', 'לוחם'])->get()->keyBy('name');

        $commander = $roles['מפקד'];
        $medic     = $roles['חובש'];
        $fighter   = $roles['לוחם'];

        // ----------------------------------------------------------------
        // Admin / Officer account (is_admin = true, no combat role needed).
        // ----------------------------------------------------------------
        User::firstOrCreate(
            ['email' => 'admin@miluim.test'],
            [
                'name'     => 'קצין תורן',     // Duty Officer
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        // ----------------------------------------------------------------
        // Soldier definitions.
        // 'roles' key contains Role model instances to attach after creation.
        // ----------------------------------------------------------------
        $soldiers = [
            // ── Commanders ──────────────────────────────────────────────
            [
                'name'     => 'דוד כהן',
                'email'    => 'david.cohen@miluim.test',
                'roles'    => [$commander, $medic],  // Commander + Medic (dual-role)
            ],
            [
                'name'     => 'אבי לוי',
                'email'    => 'avi.levi@miluim.test',
                'roles'    => [$commander],
            ],
            [
                'name'     => 'יוסף בן-דוד',
                'email'    => 'yosef.bendavid@miluim.test',
                'roles'    => [$commander, $fighter],  // Commander + Fighter (dual-role)
            ],

            // ── Medics ──────────────────────────────────────────────────
            [
                'name'     => 'מיכאל שפירא',
                'email'    => 'michael.shapira@miluim.test',
                'roles'    => [$medic],
            ],
            [
                'name'     => 'נועם גרינברג',
                'email'    => 'noam.greenberg@miluim.test',
                'roles'    => [$medic],
            ],
            [
                'name'     => 'אורי פרידמן',
                'email'    => 'uri.friedman@miluim.test',
                'roles'    => [$medic, $fighter],  // Medic + Fighter (dual-role)
            ],

            // ── Fighters ────────────────────────────────────────────────
            [
                'name'     => 'ירון אברהם',
                'email'    => 'yaron.avraham@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'שמעון רוזן',
                'email'    => 'shimon.rosen@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'אלי כץ',
                'email'    => 'eli.katz@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'בני מזרחי',
                'email'    => 'benny.mizrahi@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'ניר שלום',
                'email'    => 'nir.shalom@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'גיא הרצוג',
                'email'    => 'guy.herzog@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'עמית צור',
                'email'    => 'amit.tzur@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'ארז אלון',
                'email'    => 'erez.alon@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'רן ביטון',
                'email'    => 'ran.biton@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'תומר שרון',
                'email'    => 'tomer.sharon@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'ידידיה גולן',
                'email'    => 'yadidya.golan@miluim.test',
                'roles'    => [$fighter],
            ],
            [
                'name'     => 'דניאל נחום',
                'email'    => 'daniel.nahum@miluim.test',
                'roles'    => [$fighter],
            ],
        ];

        foreach ($soldiers as $data) {
            $rolesToAttach = $data['roles'];
            unset($data['roles']);

            $user = User::firstOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => Hash::make('password'),
                    'is_admin' => false,
                ])
            );

            // Sync roles via the explicit belongsToMany relationship.
            // syncWithoutDetaching preserves existing assignments if re-run.
            $user->roles()->syncWithoutDetaching(
                collect($rolesToAttach)->pluck('id')->toArray()
            );
        }
    }
}
