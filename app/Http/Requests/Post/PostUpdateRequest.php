<?php

namespace App\Http\Requests\Post;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PostUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $this->user()?->can('update', $post) ?? false;
    }

    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'title' => ['sometimes', 'string', 'max:255', Rule::unique('posts', 'title')->ignore($post->id)],
            'body' => ['sometimes', 'string'],
            'status' => ['sometimes', Rule::in(PostStatus::cases())],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}


