<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Information Technology',
                'code' => 'IT',
                'description' => 'Enterprise infrastructure, application development, cyber security, and technical support.',
                'status' => 'active',
            ],
            [
                'name' => 'Human Resources',
                'code' => 'HR',
                'description' => 'Talent acquisition, employee relations, organizational culture, and compliance.',
                'status' => 'active',
            ],
            [
                'name' => 'Finance & Accounting',
                'code' => 'FIN',
                'description' => 'Corporate financial planning, budgeting, audit, payroll, and asset management.',
                'status' => 'active',
            ],
            [
                'name' => 'Operations & Logistics',
                'code' => 'OPS',
                'description' => 'Supply chain coordination, vendor management, facility operations, and logistics.',
                'status' => 'active',
            ],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['code' => $dept['code']], $dept);
        }
    }
}
