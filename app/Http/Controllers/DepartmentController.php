<?php

namespace App\Http\Controllers;

use App\Http\Requests\Department\StoreDepartmentRequest;
use App\Http\Requests\Department\UpdateDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Department::class);

        $query = Department::with('manager')
            ->withCount(['users', 'tasks', 'tickets'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $departments = $query->paginate(10)->withQueryString();

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        $this->authorize('create', Department::class);

        $managers = User::where('status', 'active')->orderBy('name')->get();

        return view('departments.create', compact('managers'));
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

        $department = Department::create($request->validated());

        AuditLogService::log(
            'department.created',
            $department,
            null,
            $department->only(['name', 'code', 'manager_id', 'status'])
        );

        return redirect()->route('departments.index')
            ->with('success', "Department '{$department->name}' ({$department->code}) created successfully.");
    }

    public function show(Department $department): View
    {
        $this->authorize('view', $department);

        $department->load([
            'manager',
            'users' => fn($q) => $q->latest()->take(10),
            'tasks' => fn($q) => $q->latest()->take(10),
            'tickets' => fn($q) => $q->latest()->take(10),
        ]);

        return view('departments.show', compact('department'));
    }

    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        $managers = User::where('status', 'active')->orderBy('name')->get();

        return view('departments.edit', compact('department', 'managers'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $oldValues = $department->only(['name', 'code', 'manager_id', 'status', 'description']);
        $department->update($request->validated());

        AuditLogService::log(
            'department.updated',
            $department,
            $oldValues,
            $department->only(['name', 'code', 'manager_id', 'status', 'description'])
        );

        return redirect()->route('departments.show', $department)
            ->with('success', "Department '{$department->name}' updated successfully.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        $deptName = $department->name;
        $department->delete();

        AuditLogService::log(
            'department.deleted',
            $department,
            ['name' => $deptName, 'code' => $department->code],
            null
        );

        return redirect()->route('departments.index')
            ->with('success', "Department '{$deptName}' has been removed.");
    }
}
