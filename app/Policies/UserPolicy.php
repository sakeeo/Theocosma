<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.manage');
    }

    public function create(User $actor, ?string $role = null): bool
    {
        if (! $actor->can('users.manage')) {
            return false;
        }

        if ($role !== null && ! $actor->hasRole('Super Admin')) {
            return $role === 'Editor';
        }

        return true;
    }

    public function update(User $actor, User $target, ?string $newRole = null): bool
    {
        if (! $actor->can('users.manage')) {
            return false;
        }

        if (! $actor->hasRole('Super Admin')) {
            if (! $this->isEditorOnly($target)) {
                return false;
            }

            if ($newRole !== null && $newRole !== 'Editor') {
                return false;
            }
        }

        return true;
    }

    public function delete(User $actor, User $target): bool
    {
        if (! $actor->can('users.manage')) {
            return false;
        }

        if (! $actor->hasRole('Super Admin')) {
            return $this->isEditorOnly($target);
        }

        return true;
    }

    private function isEditorOnly(User $user): bool
    {
        return $user->hasRole('Editor')
            && ! $user->hasAnyRole(['Admin', 'Super Admin']);
    }
}
