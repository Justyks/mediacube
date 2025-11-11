<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Filters\PostFilter;
use App\Http\Requests\Post\PostIndexRequest;
use App\Http\Requests\Post\PostStoreRequest;
use App\Http\Requests\Post\PostUpdateRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    public function __construct(private readonly PostService $postService)
    {
    }

    public function index(PostIndexRequest $request, PostFilter $postFilter): JsonResponse
    {
        $posts = $this->postService->list($request->validated(), $postFilter);

        return api_response($posts);
    }

    public function store(PostStoreRequest $request): JsonResponse
    {
        $post = $this->postService->create([
            ...$request->validated(),
            'author_id' => $request->user()->id,
        ]);

        return api_response(PostResource::make($post), 201);
    }

    public function show(Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        $post->load(['author', 'lastComment.author', 'comments.author'])->loadCount('comments');

        return api_response(PostResource::make($post));
    }

    public function update(PostUpdateRequest $request, Post $post): JsonResponse
    {
        $updated = $this->postService->update($post, $request->validated());

        return api_response(PostResource::make($updated));
    }

    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $this->postService->delete($post);

        return api_response([
            'message' => 'Пост удален.',
        ], 200);
    }
}

