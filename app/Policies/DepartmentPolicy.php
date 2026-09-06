<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DepartmentPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true; // All authenticated active users can view department list/directory
    }

    public function view(User $user, Department $department): bool
    {
        if ($user->isManager() && ($user->department_id === $department->id || $department->manager_id === $user->id)) {
            return true;
        }

        if ($user->department_id === $department->id) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return false; // Admin only
    }

    public function update(User $user, Department $department): bool
    {
        return false; // Admin only
    }

    public function delete(User $user, Department $department): bool
    {
        return false; // Admin only
    }
}
