<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $currentUser = Auth::user();

        $query = User::with(['role', 'department'])->latest();

        // If manager, default to filtering or scoping within department
        if ($currentUser->isManager() && !$currentUser->isAdmin()) {
            $query->where('department_id', $currentUser->department_id);
        }

        $filters = $request->only(['search', 'role', 'department', 'status']);
        $users = $query->filter($filters)->paginate(10)->withQueryString();

        $roles = Role::all();
        $departments = Department::where('status', 'active')->get();

        return view('users.index', compact('users', 'roles', 'departments', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = Role::all();
        $departments = Department::where('status', 'active')->get();

        return view('users.create', compact('roles', 'departments'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['email_verified_at'] = now();

        $user = User::create($data);

        AuditLogService::log(
            'user.created',
            $user,
            null,
            $user->only(['name', 'email', 'role_id', 'department_id', 'status', 'job_title'])
        );

        return redirect()->route('users.index')
            ->with('success', "User account '{$user->name}' created successfully.");
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['role', 'department', 'assignedTasks' => fn($q) => $q->latest()->take(5), 'createdTickets' => fn($q) => $q->latest()->take(5)]);
        $auditLogs = $user->auditLogs()->latest('created_at')->take(10)->get();

        return view('users.show', compact('user', 'auditLogs'));
    }

    public function edit(User $user): View
    {
        $this->authorize('manageRoles', User::class);

        $roles = Role::all();
        $departments = Department::where('status', 'active')->get();

        return view('users.edit', compact('user', 'roles', 'departments'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('manageRoles', User::class);

        $oldValues = $user->only(['name', 'email', 'role_id', 'department_id', 'status', 'job_title', 'phone']);
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        AuditLogService::log(
            'user.updated',
            $user,
            $oldValues,
            $user->only(['name', 'email', 'role_id', 'department_id', 'status', 'job_title', 'phone'])
        );

        return redirect()->route('users.show', $user)
            ->with('success', "User '{$user->name}' updated successfully.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Security Policy Violation: You cannot disable your own active administrator account.');
        }

        $oldStatus = $user->status;
        $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

        $user->update(['status' => $newStatus]);

        AuditLogService::log(
            'user.status_toggled',
            $user,
            ['status' => $oldStatus],
            ['status' => $newStatus]
        );

        return back()->with('success', "User status updated to '{$newStatus}'.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Security Policy Violation: You cannot delete your own active administrator account.');
        }

        $userName = $user->name;
        $user->delete();

        AuditLogService::log(
            'user.deleted',
            $user,
            ['name' => $userName, 'email' => $user->email],
            null
        );

        return redirect()->route('users.index')
            ->with('success', "User '{$userName}' has been deleted.");
    }
}
