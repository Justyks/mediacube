<?php

namespace App\Http\Requests\Comment;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

class CommentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $comment = $this->route('comment');

        return $this->user()?->can('update', $comment) ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
        ];
    }
}


