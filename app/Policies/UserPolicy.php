<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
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
        return $user->isManager();
    }

    public function view(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        if ($user->isManager() && $user->department_id && $user->department_id === $model->department_id) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return false; // Only admin (handled in before)
    }

    public function update(User $user, User $model): bool
    {
        return $user->id === $model->id; // Users can update own profile
    }

    public function delete(User $user, User $model): bool
    {
        return false; // Only admin
    }

    public function manageRoles(User $user): bool
    {
        return false; // Only admin
    }

    public function toggleStatus(User $user, User $model): bool
    {
        return false; // Only admin
    }
}
