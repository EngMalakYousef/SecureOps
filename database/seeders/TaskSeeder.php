<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $itDept = Department::where('code', 'IT')->first();
        $hrDept = Department::where('code', 'HR')->first();
        $finDept = Department::where('code', 'FIN')->first();
        $opsDept = Department::where('code', 'OPS')->first();

        $itManager = User::where('email', 'it.manager@secureops.local')->first();
        $hrManager = User::where('email', 'hr.manager@secureops.local')->first();
        $finManager = User::where('email', 'fin.manager@secureops.local')->first();

        $alex = User::where('email', 'alex.dev@secureops.local')->first();
        $sarah = User::where('email', 'sarah.qa@secureops.local')->first();
        $emily = User::where('email', 'emily.hr@secureops.local')->first();
        $michael = User::where('email', 'michael.fin@secureops.local')->first();

        $tasks = [
            [
                'task_number' => 'TSK-2026-0001',
                'title' => 'Perform Quarterly Penetration Test on Customer Portal',
                'description' => 'Conduct automated and manual security assessments targeting OWASP Top 10 vulnerabilities, specifically focusing on IDOR, broken authentication, and SSRF.',
                'priority' => 'critical',
                'status' => 'in_progress',
                'due_date' => now()->addDays(5)->toDateString(),
                'assigned_to' => $sarah->id,
                'department_id' => $itDept->id,
                'created_by' => $itManager->id,
                'comments' => [
                    ['user_id' => $itManager->id, 'comment' => 'Please prioritize testing on the OAuth authorization endpoints first.'],
                    ['user_id' => $sarah->id, 'comment' => 'Initial Burp Suite passive scan completed. Commencing authenticated API fuzzing today.'],
                ],
            ],
            [
                'task_number' => 'TSK-2026-0002',
                'title' => 'Implement RBAC Middleware & Security Headers Refactor',
                'description' => 'Ensure strict CSP, Frame options, Content-Type headers are attached to all web and API responses, and verify policy gating on all controller actions.',
                'priority' => 'high',
                'status' => 'completed',
                'due_date' => now()->subDays(2)->toDateString(),
                'completed_at' => now()->subDays(1),
                'assigned_to' => $alex->id,
                'department_id' => $itDept->id,
                'created_by' => $itManager->id,
                'comments' => [
                    ['user_id' => $alex->id, 'comment' => 'CSP policy defined and verified with zero console violations.'],
                ],
            ],
            [
                'task_number' => 'TSK-2026-0003',
                'title' => 'Annual Cyber Security Awareness Training Program',
                'description' => 'Coordinate with IT security team to distribute training modules regarding phishing prevention, password hygiene, and social engineering awareness to all 250+ employees.',
                'priority' => 'medium',
                'status' => 'in_progress',
                'due_date' => now()->addDays(14)->toDateString(),
                'assigned_to' => $emily->id,
                'department_id' => $hrDept->id,
                'created_by' => $hrManager->id,
                'comments' => [
                    ['user_id' => $emily->id, 'comment' => 'Interactive quiz draft is prepared and under review.'],
                ],
            ],
            [
                'task_number' => 'TSK-2026-0004',
                'title' => 'Q3 Financial Compliance & SOX Audit Preparation',
                'description' => 'Review journal entry authorization trails, segregation of duties logs, and verify access restriction controls across all financial accounting systems.',
                'priority' => 'high',
                'status' => 'pending',
                'due_date' => now()->addDays(10)->toDateString(),
                'assigned_to' => $michael->id,
                'department_id' => $finDept->id,
                'created_by' => $finManager->id,
                'comments' => [],
            ],
            [
                'task_number' => 'TSK-2026-0005',
                'title' => 'Rotate Production Database Master Encryption Keys',
                'description' => 'Perform zero-downtime rotation of envelope encryption keys in Key Management Service (KMS) and verify backup restoration integrity.',
                'priority' => 'critical',
                'status' => 'pending',
                'due_date' => now()->addDays(3)->toDateString(),
                'assigned_to' => $alex->id,
                'department_id' => $itDept->id,
                'created_by' => $itManager->id,
                'comments' => [],
            ],
        ];

        foreach ($tasks as $taskData) {
            $comments = $taskData['comments'] ?? [];
            unset($taskData['comments']);

            $task = Task::firstOrCreate(
                ['task_number' => $taskData['task_number']],
                $taskData
            );

            foreach ($comments as $comment) {
                TaskComment::create([
                    'task_id' => $task->id,
                    'user_id' => $comment['user_id'],
                    'comment' => $comment['comment'],
                ]);
            }
        }
    }
}
