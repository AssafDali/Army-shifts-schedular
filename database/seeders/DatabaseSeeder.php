<?php

// database/seeders/DatabaseSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order matters:
     *  1. RoleSeeder      — base data; UserSeeder and TaskTemplateSeeder both depend on it.
     *  2. UserSeeder      — creates soldiers and attaches their roles.
     *  3. TaskTemplateSeeder — creates task templates, role requirements, and shift instances.
     */
    public function run(): void
    {
        $this->call([
            // RoleSeeder::class,
            // UserSeeder::class,
            // TaskTemplateSeeder::class,
            RealisticCompanySeeder::class,
        ]);
    }
}
