<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Post;

class CommentService
{
    public function __construct(private readonly PostService $postService)
    {
    }

    public function create(Post $post, array $data): Comment
    {
        $comment = $post->comments()->create([
            'author_id' => $data['author_id'],
            'body' => $data['body'],
        ]);

        $this->postService->invalidateCaches();

        return $comment->load('author');
    }

    public function update(Comment $comment, array $data): Comment
    {
        $comment->update([
            'body' => $data['body'],
        ]);

        $this->postService->invalidateCaches();

        return $comment->fresh('author');
    }

    public function delete(Comment $comment): void
    {
        $comment->delete();

        $this->postService->invalidateCaches();
    }
}

