<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskPolicy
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
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        if ($task->assigned_to === $user->id || $task->created_by === $user->id) {
            return true;
        }

        if ($user->isManager() && $user->department_id && $user->department_id === $task->department_id) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->isManager() && $user->department_id && $user->department_id === $task->department_id) {
            return true;
        }

        return $task->created_by === $user->id;
    }

    public function updateStatus(User $user, Task $task): bool
    {
        if ($task->assigned_to === $user->id || $task->created_by === $user->id) {
            return true;
        }

        if ($user->isManager() && $user->department_id && $user->department_id === $task->department_id) {
            return true;
        }

        return false;
    }

    public function addComment(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        if ($user->isManager() && $user->department_id && $user->department_id === $task->department_id) {
            return true;
        }

        return false;
    }
}
