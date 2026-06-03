<?php

// database/seeders/RoleSeeder.php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the three core military roles in Hebrew.
     * All other seeders depend on these existing first.
     */
    public function run(): void
    {
        $roles = [
            'מפקד',  // Commander
            'חובש',  // Medic
            'לוחם',  // Fighter
        ];

        foreach ($roles as $name) {
            Role::firstOrCreate(['name' => $name]);
        }
    }
}
