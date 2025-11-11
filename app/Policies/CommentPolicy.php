<?php

namespace App\Policies;

use App\Enums\RoleEnum;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

class CommentPolicy
{
    public function create(User $user, Post $post): bool
    {
        return $user->hasAnyRole(RoleEnum::ADMIN->value, RoleEnum::EDITOR->value);
    }

    public function update(User $user, Comment $comment): bool
    {
        if ($user->hasRole(RoleEnum::ADMIN->value)) {
            return true;
        }

        if ($user->hasRole(RoleEnum::EDITOR->value) && $comment->author_id === $user->id) {
            return true;
        }

        return false;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $this->update($user, $comment);
    }
}


