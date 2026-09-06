<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        if ($user->isManager()) {
            return $this->managerDashboard($user);
        }

        return $this->employeeDashboard($user);
    }

    protected function adminDashboard(): View
    {
        $metrics = [
            'total_users' => User::count(),
            'active_users' => User::where('status', 'active')->count(),
            'total_departments' => Department::count(),
            'total_tasks' => Task::count(),
            'pending_tasks' => Task::where('status', 'pending')->count(),
            'in_progress_tasks' => Task::where('status', 'in_progress')->count(),
            'completed_tasks' => Task::where('status', 'completed')->count(),
            'critical_tasks' => Task::where('priority', 'critical')->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'total_tickets' => Ticket::count(),
            'open_tickets' => Ticket::where('status', 'open')->count(),
            'resolved_tickets' => Ticket::where('status', 'resolved')->count(),
            'audit_logs_count' => AuditLog::count(),
        ];

        $chartData = [
            'task_status' => [
                'pending' => Task::where('status', 'pending')->count(),
                'in_progress' => Task::where('status', 'in_progress')->count(),
                'completed' => Task::where('status', 'completed')->count(),
                'cancelled' => Task::where('status', 'cancelled')->count(),
            ],
            'task_priority' => [
                'low' => Task::where('priority', 'low')->count(),
                'medium' => Task::where('priority', 'medium')->count(),
                'high' => Task::where('priority', 'high')->count(),
                'critical' => Task::where('priority', 'critical')->count(),
            ],
            'department_tickets' => Department::withCount('tickets')->get()->map(fn($d) => [
                'name' => $d->code,
                'count' => $d->tickets_count,
            ]),
        ];

        $criticalTasks = Task::with(['assignedUser', 'department'])
            ->where('priority', 'critical')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->latest()
            ->take(5)
            ->get();

        $recentAuditLogs = AuditLog::with('user')
            ->latest('created_at')
            ->take(8)
            ->get();

        return view('dashboard.admin', compact('metrics', 'chartData', 'criticalTasks', 'recentAuditLogs'));
    }

    protected function managerDashboard(User $user): View
    {
        $deptId = $user->department_id;
        $department = $user->department;

        $deptTaskQuery = Task::where('department_id', $deptId);
        $deptTicketQuery = Ticket::where('department_id', $deptId);

        $metrics = [
            'department_members' => User::where('department_id', $deptId)->where('status', 'active')->count(),
            'total_tasks' => (clone $deptTaskQuery)->count(),
            'pending_tasks' => (clone $deptTaskQuery)->where('status', 'pending')->count(),
            'in_progress_tasks' => (clone $deptTaskQuery)->where('status', 'in_progress')->count(),
            'completed_tasks' => (clone $deptTaskQuery)->where('status', 'completed')->count(),
            'critical_tasks' => (clone $deptTaskQuery)->where('priority', 'critical')->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'open_tickets' => (clone $deptTicketQuery)->where('status', 'open')->count(),
            'in_progress_tickets' => (clone $deptTicketQuery)->where('status', 'in_progress')->count(),
            'resolved_tickets' => (clone $deptTicketQuery)->where('status', 'resolved')->count(),
        ];

        $chartData = [
            'task_status' => [
                'pending' => (clone $deptTaskQuery)->where('status', 'pending')->count(),
                'in_progress' => (clone $deptTaskQuery)->where('status', 'in_progress')->count(),
                'completed' => (clone $deptTaskQuery)->where('status', 'completed')->count(),
                'cancelled' => (clone $deptTaskQuery)->where('status', 'cancelled')->count(),
            ],
        ];

        $recentTasks = Task::with('assignedUser')
            ->where('department_id', $deptId)
            ->latest()
            ->take(6)
            ->get();

        $recentTickets = Ticket::with(['creator', 'assignedAgent'])
            ->where('department_id', $deptId)
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.manager', compact('department', 'metrics', 'chartData', 'recentTasks', 'recentTickets'));
    }

    protected function employeeDashboard(User $user): View
    {
        $myTasksQuery = Task::where('assigned_to', $user->id);
        $myTicketsQuery = Ticket::where('created_by', $user->id);

        $metrics = [
            'assigned_tasks' => (clone $myTasksQuery)->count(),
            'pending_tasks' => (clone $myTasksQuery)->where('status', 'pending')->count(),
            'in_progress_tasks' => (clone $myTasksQuery)->where('status', 'in_progress')->count(),
            'completed_tasks' => (clone $myTasksQuery)->where('status', 'completed')->count(),
            'my_tickets' => (clone $myTicketsQuery)->count(),
            'open_tickets' => (clone $myTicketsQuery)->where('status', 'open')->count(),
            'resolved_tickets' => (clone $myTicketsQuery)->where('status', 'resolved')->count(),
        ];

        $urgentTasks = Task::with('department')
            ->where('assigned_to', $user->id)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->take(6)
            ->get();

        $recentTickets = Ticket::with('department')
            ->where('created_by', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $recentActivity = $user->auditLogs()
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('dashboard.employee', compact('metrics', 'urgentTasks', 'recentTickets', 'recentActivity'));
    }
}
