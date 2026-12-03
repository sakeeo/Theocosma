<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('posts.create') || $user->can('posts.update') || $user->can('posts.publish') || $user->can('posts.delete');
    }

    public function view(User $user, Post $post): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('posts.create');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can('posts.update');
    }

    public function publish(User $user, ?Post $post = null): bool
    {
        return $user->can('posts.publish');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can('posts.delete');
    }
}
