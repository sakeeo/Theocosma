<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * Create a new user and assign their role inside a transaction.
     *
     * @param  array{name: string, email: string, password: string, role: string, is_active?: bool}  $data
     */
    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->syncRoles([$data['role']]);

            return $user;
        });
    }

    /**
     * Update a user while enforcing self-deactivation and last active Super Admin invariants.
     *
     * @param  array{name: string, email: string, password?: ?string, role: string, is_active: bool}  $data
     */
    public function updateUser(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $isActive = $data['is_active'];
            $newRole = $data['role'];

            if ($actor->is($target) && ! $isActive) {
                throw ValidationException::withMessages([
                    'is_active' => __('You cannot deactivate your own account.'),
                ]);
            }

            if ($target->hasRole('Super Admin') && $target->is_active) {
                $isDemoting = $newRole !== 'Super Admin';
                $isDeactivating = ! $isActive;

                if (($isDemoting || $isDeactivating) && ! $this->hasOtherActiveSuperAdmin($target)) {
                    $field = $isDeactivating ? 'is_active' : 'role';

                    throw ValidationException::withMessages([
                        $field => __('At least one active Super Admin must remain.'),
                    ]);
                }
            }

            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $isActive,
            ];

            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $target->fill($attributes)->save();
            $target->syncRoles([$newRole]);

            return $target;
        });
    }

    /**
     * Delete a user while enforcing self-deletion and last active Super Admin invariants.
     */
    public function deleteUser(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            if ($actor->is($target)) {
                throw ValidationException::withMessages([
                    'user' => __('You cannot delete your own account.'),
                ]);
            }

            if ($target->hasRole('Super Admin') && $target->is_active && ! $this->hasOtherActiveSuperAdmin($target)) {
                throw ValidationException::withMessages([
                    'user' => __('At least one active Super Admin must remain.'),
                ]);
            }

            $target->delete();
        });
    }

    private function hasOtherActiveSuperAdmin(User $excludedUser): bool
    {
        return User::role('Super Admin')
            ->where('is_active', true)
            ->whereKeyNot($excludedUser->getKey())
            ->lockForUpdate()
            ->exists();
    }
}
