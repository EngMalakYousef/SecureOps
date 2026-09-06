<?php

namespace Database\Seeders;

use App\Services\AuditLogService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DepartmentSeeder::class,
            UserSeeder::class,
            TaskSeeder::class,
            TicketSeeder::class,
        ]);

        // Seed initial audit log entries
        AuditLogService::log(
            'system.seeded',
            null,
            null,
            ['environment' => app()->environment(), 'version' => '1.0.0'],
            ['initial_setup' => 'Roles, departments, users, tasks, tickets populated successfully.'],
            1
        );
    }
}
