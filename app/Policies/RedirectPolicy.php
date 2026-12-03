<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;

class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('seo.manage_technical');
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.manage_technical');
    }

    public function create(User $user): bool
    {
        return $user->can('seo.manage_technical');
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.manage_technical');
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->can('seo.manage_technical');
    }
}
