<?php

namespace App\Http\Requests\Comment;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;

class CommentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $this->user()?->can('create', [Comment::class, $post]) ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
        ];
    }
}


