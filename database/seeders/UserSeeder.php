<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $managerRole = Role::where('slug', 'manager')->first();
        $employeeRole = Role::where('slug', 'employee')->first();

        $itDept = Department::where('code', 'IT')->first();
        $hrDept = Department::where('code', 'HR')->first();
        $finDept = Department::where('code', 'FIN')->first();
        $opsDept = Department::where('code', 'OPS')->first();

        // 1. Super Administrator
        $admin = User::firstOrCreate(
            ['email' => 'admin@secureops.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('SecureOps@2026!Admin'),
                'role_id' => $adminRole->id,
                'department_id' => $itDept->id,
                'status' => 'active',
                'job_title' => 'Chief Information Security Officer (CISO)',
                'phone' => '+1 (555) 019-2831',
                'email_verified_at' => now(),
            ]
        );

        // 2. Department Managers
        $itManager = User::firstOrCreate(
            ['email' => 'it.manager@secureops.local'],
            [
                'name' => 'Marcus Vance',
                'password' => Hash::make('SecureOps@2026!Manager'),
                'role_id' => $managerRole->id,
                'department_id' => $itDept->id,
                'status' => 'active',
                'job_title' => 'IT Operations Director',
                'phone' => '+1 (555) 019-4412',
                'email_verified_at' => now(),
            ]
        );
        $itDept->update(['manager_id' => $itManager->id]);

        $hrManager = User::firstOrCreate(
            ['email' => 'hr.manager@secureops.local'],
            [
                'name' => 'Elena Rostova',
                'password' => Hash::make('SecureOps@2026!Manager'),
                'role_id' => $managerRole->id,
                'department_id' => $hrDept->id,
                'status' => 'active',
                'job_title' => 'Head of Human Capital',
                'phone' => '+1 (555) 019-8833',
                'email_verified_at' => now(),
            ]
        );
        $hrDept->update(['manager_id' => $hrManager->id]);

        $finManager = User::firstOrCreate(
            ['email' => 'fin.manager@secureops.local'],
            [
                'name' => 'David Sterling',
                'password' => Hash::make('SecureOps@2026!Manager'),
                'role_id' => $managerRole->id,
                'department_id' => $finDept->id,
                'status' => 'active',
                'job_title' => 'Director of Financial Operations',
                'phone' => '+1 (555) 019-9944',
                'email_verified_at' => now(),
            ]
        );
        $finDept->update(['manager_id' => $finManager->id]);

        $opsManager = User::firstOrCreate(
            ['email' => 'ops.manager@secureops.local'],
            [
                'name' => 'Carlos Mendez',
                'password' => Hash::make('SecureOps@2026!Manager'),
                'role_id' => $managerRole->id,
                'department_id' => $opsDept->id,
                'status' => 'active',
                'job_title' => 'VP of Operations',
                'phone' => '+1 (555) 019-5566',
                'email_verified_at' => now(),
            ]
        );
        $opsDept->update(['manager_id' => $opsManager->id]);

        // 3. Organization Employees
        $employees = [
            [
                'name' => 'Alex Chen',
                'email' => 'alex.dev@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $itDept->id,
                'status' => 'active',
                'job_title' => 'Senior Backend Engineer',
                'phone' => '+1 (555) 019-7711',
            ],
            [
                'name' => 'Sarah Jenkins',
                'email' => 'sarah.qa@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $itDept->id,
                'status' => 'active',
                'job_title' => 'Application Security QA Engineer',
                'phone' => '+1 (555) 019-7722',
            ],
            [
                'name' => 'Emily Watson',
                'email' => 'emily.hr@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $hrDept->id,
                'status' => 'active',
                'job_title' => 'Senior Talent Acquisition Partner',
                'phone' => '+1 (555) 019-7733',
            ],
            [
                'name' => 'Michael Chang',
                'email' => 'michael.fin@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $finDept->id,
                'status' => 'active',
                'job_title' => 'Senior Financial Analyst',
                'phone' => '+1 (555) 019-7744',
            ],
            [
                'name' => 'Lisa Gomez',
                'email' => 'lisa.ops@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $opsDept->id,
                'status' => 'active',
                'job_title' => 'Supply Chain Specialist',
                'phone' => '+1 (555) 019-7755',
            ],
            [
                'name' => 'David Miller',
                'email' => 'david.inactive@secureops.local',
                'password' => Hash::make('SecureOps@2026!Pass'),
                'role_id' => $employeeRole->id,
                'department_id' => $itDept->id,
                'status' => 'inactive',
                'job_title' => 'Junior Associate (Account Deactivated)',
                'phone' => '+1 (555) 019-7766',
            ],
        ];

        foreach ($employees as $emp) {
            User::firstOrCreate(
                ['email' => $emp['email']],
                array_merge($emp, ['email_verified_at' => now()])
            );
        }
    }
}
