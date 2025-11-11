<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Helpers\CacheKeyHelper;
use App\Http\Filters\PostFilter;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PostService
{
    private const LIST_CACHE_PREFIX = 'posts:list';
    private const LIST_CACHE_TTL_MINUTES = 5;

    public function __construct(private readonly AnalyticsService $analyticsService)
    {
    }

    public function list(array $filters, PostFilter $postFilter): array
    {
        $cacheKey = $this->buildListCacheKey($filters);

        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::LIST_CACHE_TTL_MINUTES),
            function () use ($filters, $postFilter) {
                $paginator = $this->buildListQuery( $postFilter)->paginate(
                    perPage: (int) ($filters['per_page'] ?? 15),
                    columns: ['*'],
                    pageName: 'page',
                    page: $filters['page'] ?? null
                );

                $resource = PostResource::collection($paginator);

                return $resource->response()->getData(true);
            }
        );

        return $result;
    }

    public function show(int $id): array
    {
        $post = Post::query()
            ->with([
                'author',
                'comments.author',
            ])
            ->withCount('comments')
            ->find($id);

        if (! $post) {
            throw (new ModelNotFoundException())->setModel(Post::class, [$id]);
        }

        return \App\Http\Resources\PostResource::make($post)->resolve();
    }

    public function create(array $data): Post
    {
        $status = $data['status'] ?? PostStatus::DRAFT->value;
        $isPublished = Post::isPublishedStatus($status);

        try {
            $post = Post::query()->create([
                'title' => $data['title'],
                'body' => $data['body'],
                'author_id' => $data['author_id'],
                'status' => $status,
                'published_at' => $isPublished
                    ? ($data['published_at'] ?? now())
                    : null,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueTitleException($exception)) {
                throw ValidationException::withMessages([
                    'title' => ['Пост с таким заголовком уже существует.'],
                ]);
            }

            throw $exception;
        }

        $this->invalidateCaches();

        return $post->fresh(['author', 'lastComment.author'])->loadCount('comments');
    }

    public function update(Post $post, array $data): Post
    {
        $data['published_at'] = Post::isPublishedStatus($data['status'])
            ? ($data['published_at'] ?? $post->published_at ?? now())
            : null;

        $post->update($data);

        $this->invalidateCaches();

        return $post->fresh(['author', 'lastComment.author'])->loadCount('comments');
    }

    public function delete(Post $post): void
    {
        $post->delete();

        $this->invalidateCaches();
    }

    public function flushListCache(): void
    {
        $keys = CacheKeyHelper::pullIndex(self::LIST_CACHE_PREFIX);

        if (! empty($keys)) {
            Cache::deleteMultiple($keys);
        }
    }

    public function invalidateCaches(): void
    {
        $this->flushListCache();
        $this->analyticsService->flush();
    }

    private function buildListQuery(PostFilter $postFilter): Builder
    {
        return Post::query()
            ->with(['author', 'lastComment.author'])
            ->withCount('comments')
            ->filter($postFilter);
    }

    private function buildListCacheKey(array $filters): string
    {
        $defaults = [
            'page' => null,
            'per_page' => 15,
            'sort' => 'published_at',
            'direction' => 'desc',
            'status' => null,
            'q' => null,
            'published_from' => null,
            'published_to' => null,
        ];

        return CacheKeyHelper::buildCacheKey(
            self::LIST_CACHE_PREFIX,
            $filters,
            array_keys($defaults),
            $defaults
        );
    }

    private function isUniqueTitleException(QueryException $exception): bool
    {
        $constraintName = $exception->errorInfo[2] ?? $exception->getMessage();

        return str_contains($constraintName, 'posts_title_unique') || str_contains($constraintName, 'posts_title_key');
    }
}

