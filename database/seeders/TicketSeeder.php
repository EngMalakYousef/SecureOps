<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $itDept = Department::where('code', 'IT')->first();
        $hrDept = Department::where('code', 'HR')->first();
        $finDept = Department::where('code', 'FIN')->first();

        $itManager = User::where('email', 'it.manager@secureops.local')->first();
        $alex = User::where('email', 'alex.dev@secureops.local')->first();
        $sarah = User::where('email', 'sarah.qa@secureops.local')->first();
        $emily = User::where('email', 'emily.hr@secureops.local')->first();
        $michael = User::where('email', 'michael.fin@secureops.local')->first();

        $tickets = [
            [
                'ticket_number' => 'TCK-2026-0001',
                'subject' => 'Request VPN & SSH Access for Staging Security Review',
                'description' => 'Need isolated VPN access and Bastion host SSH credentials to execute authorized vulnerability testing on the upcoming v2.4 staging release cluster.',
                'category' => 'Access Request',
                'priority' => 'high',
                'status' => 'in_progress',
                'created_by' => $sarah->id,
                'assigned_to' => $alex->id,
                'department_id' => $itDept->id,
                'replies' => [
                    [
                        'user_id' => $alex->id,
                        'message' => 'VPN configuration profile generated. Please verify your MFA token before authenticating.',
                        'is_internal_note' => false,
                    ],
                    [
                        'user_id' => $itManager->id,
                        'message' => 'Manager approval verified. Security team access granted for 30 days.',
                        'is_internal_note' => true,
                    ],
                ],
            ],
            [
                'ticket_number' => 'TCK-2026-0002',
                'subject' => 'Suspicious Phishing Email Reported in HR Inbox',
                'description' => 'Received an external email claiming to be corporate executive demanding urgent wire transfer via gift card links. Sender domain spoofed.',
                'category' => 'Technical Support',
                'priority' => 'critical',
                'status' => 'resolved',
                'resolved_at' => now()->subHours(4),
                'created_by' => $emily->id,
                'assigned_to' => $sarah->id,
                'department_id' => $itDept->id,
                'replies' => [
                    [
                        'user_id' => $sarah->id,
                        'message' => 'Confirmed malicious spoofed email headers. Added domain to enterprise mail firewall blocklist and purged copy from mailboxes.',
                        'is_internal_note' => false,
                    ],
                ],
            ],
            [
                'ticket_number' => 'TCK-2026-0003',
                'subject' => 'Accounting ERP Report Export Formatting Glitch',
                'description' => 'When downloading the Q2 balance sheet CSV, special characters in vendor names cause alignment distortion in spreadsheet viewers.',
                'category' => 'General',
                'priority' => 'medium',
                'status' => 'open',
                'created_by' => $michael->id,
                'assigned_to' => null,
                'department_id' => $finDept->id,
                'replies' => [],
            ],
        ];

        foreach ($tickets as $tData) {
            $replies = $tData['replies'] ?? [];
            unset($tData['replies']);

            $ticket = Ticket::firstOrCreate(
                ['ticket_number' => $tData['ticket_number']],
                $tData
            );

            foreach ($replies as $reply) {
                TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $reply['user_id'],
                    'message' => $reply['message'],
                    'is_internal_note' => $reply['is_internal_note'],
                ]);
            }
        }
    }
}
