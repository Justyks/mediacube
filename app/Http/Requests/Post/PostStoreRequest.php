<?php

namespace App\Http\Requests\Post;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PostStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Post::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('posts', 'title')],
            'body' => ['required', 'string'],
            'status' => ['sometimes', Rule::in(PostStatus::cases())],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}


