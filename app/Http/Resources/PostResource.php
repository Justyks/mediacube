<?php

namespace App\Http\Resources;

use App\Enums\PostStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $commentsCount = $this->comments_count ?? ($this->relationLoaded('comments') ? $this->comments->count() : 0);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'author' => UserResource::make($this->whenLoaded('author')),
            'comments_count' => (int) $commentsCount,
            'last_comment' => CommentResource::make($this->whenLoaded('lastComment')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
        ];
    }
}

