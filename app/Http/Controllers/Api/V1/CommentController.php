<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\CommentStoreRequest;
use App\Http\Requests\Comment\CommentUpdateRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    public function __construct(private readonly CommentService $commentService)
    {
    }

    public function index(Post $post): JsonResponse
    {
        $comments = $post->comments()->with('author')->latest()->paginate(15);

        $resource = CommentResource::collection($comments);

        return api_response($resource->response()->getData(true));
    }

    public function store(CommentStoreRequest $request, Post $post): JsonResponse
    {
        $comment = $this->commentService->create($post, [
            ...$request->validated(),
            'author_id' => $request->user()->id,
        ]);

        return api_response(CommentResource::make($comment), 201);
    }

    public function update(CommentUpdateRequest $request, Post $post, Comment $comment): JsonResponse
    {
        $this->ensureCommentBelongsToPost($post, $comment);
        $this->authorize('update', $comment);

        $updated = $this->commentService->update($comment, $request->validated());

        return api_response(CommentResource::make($updated));
    }

    public function destroy(Post $post, Comment $comment): JsonResponse
    {
        $this->ensureCommentBelongsToPost($post, $comment);
        $this->authorize('delete', $comment);

        $this->commentService->delete($comment);

        return api_response([
            'message' => 'Комментарий удален.',
        ]);
    }

    private function ensureCommentBelongsToPost(Post $post, Comment $comment): void
    {
        if ($comment->post_id !== $post->id) {
            abort(404);
        }
    }
}

