<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(): bool
    {
        return true;
    }

    public function view(?User $user, Post $post): bool
    {
        if ($post->isPublished()) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->hasRole(RoleEnum::ADMIN->value)
            || $post->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(RoleEnum::ADMIN->value, RoleEnum::EDITOR->value);
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->hasRole(RoleEnum::ADMIN->value)) {
            return true;
        }

        if ($user->hasRole(RoleEnum::EDITOR->value) && $post->author_id === $user->id) {
            return true;
        }

        return false;
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}

