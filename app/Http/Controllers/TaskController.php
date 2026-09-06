<?php

namespace App\Http\Controllers;

use App\Http\Requests\Task\StoreTaskCommentRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateTaskStatusRequest;
use App\Models\Department;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $currentUser = Auth::user();

        $query = Task::with(['assignedUser', 'department', 'creator'])->latest();

        // Scope queries by role
        if ($currentUser->isEmployee()) {
            $query->where('assigned_to', $currentUser->id);
        } elseif ($currentUser->isManager() && !$currentUser->isAdmin()) {
            $query->where('department_id', $currentUser->department_id);
        }

        $filters = $request->only(['search', 'status', 'priority', 'department', 'assigned_to']);
        $tasks = $query->filter($filters)->paginate(10)->withQueryString();

        $departments = Department::where('status', 'active')->get();
        $assignees = $currentUser->isAdmin()
            ? User::where('status', 'active')->get()
            : User::where('status', 'active')->where('department_id', $currentUser->department_id)->get();

        return view('tasks.index', compact('tasks', 'departments', 'assignees', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Task::class);

        $currentUser = Auth::user();

        if ($currentUser->isAdmin()) {
            $departments = Department::where('status', 'active')->get();
            $users = User::where('status', 'active')->get();
        } else {
            $departments = Department::where('id', $currentUser->department_id)->get();
            $users = User::where('department_id', $currentUser->department_id)->where('status', 'active')->get();
        }

        return view('tasks.create', compact('departments', 'users'));
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $currentUser = Auth::user();

        return DB::transaction(function () use ($request, $currentUser) {
            $taskCount = Task::count() + 1;
            $taskNumber = 'TSK-' . date('Ym') . '-' . str_pad((string)$taskCount, 4, '0', STR_PAD_LEFT);

            $data = $request->validated();
            $data['task_number'] = $taskNumber;
            $data['created_by'] = $currentUser->id;

            if ($data['status'] === 'completed') {
                $data['completed_at'] = now();
            }

            $attachmentFile = $request->file('attachment');
            unset($data['attachment']);

            $task = Task::create($data);

            if ($attachmentFile) {
                FileStorageService::store($attachmentFile, $task, $currentUser);
            }

            AuditLogService::log(
                'task.created',
                $task,
                null,
                [
                    'task_number' => $task->task_number,
                    'title' => $task->title,
                    'priority' => $task->priority,
                    'status' => $task->status,
                    'assigned_to' => $task->assigned_to,
                    'department_id' => $task->department_id,
                ]
            );

            return redirect()->route('tasks.show', $task)
                ->with('success', "Task {$task->task_number} created successfully.");
        });
    }

    public function show(Task $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'assignedUser',
            'creator',
            'department',
            'attachments.uploader',
            'comments.user',
            'comments.attachments.uploader',
        ]);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);

        $currentUser = Auth::user();

        if ($currentUser->isAdmin()) {
            $departments = Department::where('status', 'active')->get();
            $users = User::where('status', 'active')->get();
        } else {
            $departments = Department::where('id', $currentUser->department_id)->get();
            $users = User::where('department_id', $currentUser->department_id)->where('status', 'active')->get();
        }

        return view('tasks.edit', compact('task', 'departments', 'users'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $currentUser = Auth::user();

        return DB::transaction(function () use ($request, $task, $currentUser) {
            $oldValues = $task->only(['title', 'description', 'priority', 'status', 'due_date', 'assigned_to', 'department_id']);
            $data = $request->validated();

            if ($data['status'] === 'completed' && !$task->completed_at) {
                $data['completed_at'] = now();
            } elseif ($data['status'] !== 'completed') {
                $data['completed_at'] = null;
            }

            $attachmentFile = $request->file('attachment');
            unset($data['attachment']);

            $task->update($data);

            if ($attachmentFile) {
                FileStorageService::store($attachmentFile, $task, $currentUser);
            }

            AuditLogService::log(
                'task.updated',
                $task,
                $oldValues,
                $task->only(['title', 'description', 'priority', 'status', 'due_date', 'assigned_to', 'department_id'])
            );

            return redirect()->route('tasks.show', $task)
                ->with('success', "Task {$task->task_number} updated successfully.");
        });
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('updateStatus', $task);
        $currentUser = Auth::user();

        $oldStatus = $task->status;
        $newStatus = $request->validated('status');
        $commentText = $request->validated('comment');

        $completedAt = $newStatus === 'completed' ? now() : null;

        $task->update([
            'status' => $newStatus,
            'completed_at' => $completedAt,
        ]);

        if (!empty($commentText)) {
            TaskComment::create([
                'task_id' => $task->id,
                'user_id' => $currentUser->id,
                'comment' => "Status changed to " . ucfirst(str_replace('_', ' ', $newStatus)) . ": " . $commentText,
            ]);
        }

        AuditLogService::log(
            'task.status_changed',
            $task,
            ['status' => $oldStatus],
            ['status' => $newStatus, 'comment' => $commentText]
        );

        return back()->with('success', "Task status updated to '" . ucfirst(str_replace('_', ' ', $newStatus)) . "'.");
    }

    public function addComment(StoreTaskCommentRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('addComment', $task);
        $currentUser = Auth::user();

        return DB::transaction(function () use ($request, $task, $currentUser) {
            $comment = TaskComment::create([
                'task_id' => $task->id,
                'user_id' => $currentUser->id,
                'comment' => $request->validated('comment'),
            ]);

            if ($request->hasFile('attachment')) {
                FileStorageService::store($request->file('attachment'), $comment, $currentUser);
            }

            AuditLogService::log(
                'task.commented',
                $task,
                null,
                ['task_id' => $task->id, 'comment_id' => $comment->id]
            );

            return back()->with('success', 'Comment added successfully.');
        });
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $taskNumber = $task->task_number;
        $task->delete();

        AuditLogService::log(
            'task.deleted',
            $task,
            ['task_number' => $taskNumber, 'title' => $task->title],
            null
        );

        return redirect()->route('tasks.index')
            ->with('success', "Task {$taskNumber} has been deleted.");
    }
}
