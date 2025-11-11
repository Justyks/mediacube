<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Helpers\CacheKeyHelper;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    private const CACHE_TTL_MINUTES = 10;

    public function posts(array $filters): array
    {
        $cacheKey = CacheKeyHelper::buildCacheKey(
            'analytics:posts',
            $filters,
            ['interval', 'from', 'to']
        );

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () use ($filters) {
                $interval = $filters['interval'] ?? 'day';
                $from = $filters['from'] ?? null;
                $to = $filters['to'] ?? null;
                return [
                    'by_status' => $this->postStatusCounts(),
                    'created_over_time' => $this->postCreationOverTime($interval, $from, $to),
                    'average_comments_per_post' => $this->averageCommentsPerPost(),
                    'top_commented_posts' => $this->topCommentedPosts(),
                ];
            }
        );
    }

    public function comments(array $filters): array
    {
        $cacheKey = CacheKeyHelper::buildCacheKey(
            'analytics:comments',
            $filters,
            ['interval', 'from', 'to']
        );

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () use ($filters) {
                $interval = $filters['interval'] ?? 'day';
                $from = $filters['from'] ?? null;
                $to = $filters['to'] ?? null;
                return [
                    'total' => $this->commentTotal(),
                    'count_over_time' => $this->commentCountOverTime($interval, $from, $to),
                    'activity_by_hour' => $this->commentActivityByHour(),
                    'activity_by_weekday' => $this->commentActivityByWeekday(),
                ];
            }
        );
    }

    public function users(): array
    {
        return Cache::remember(
            'analytics:users',
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () {
                return [
                    'count_by_role' => $this->userCountsByRole(),
                    'top_authors' => $this->topAuthors(),
                    'top_commentators' => $this->topCommentators(),
                ];
            }
        );
    }

    public function flush(): void
    {
        Cache::forget('analytics:users');

        $postsKeys = CacheKeyHelper::pullIndex('analytics:posts');
        if (!empty($postsKeys)) {
            Cache::deleteMultiple($postsKeys);
        }

        $commentsKeys = CacheKeyHelper::pullIndex('analytics:comments');
        if (!empty($commentsKeys)) {
            Cache::deleteMultiple($commentsKeys);
        }
    }

    private function postStatusCounts(): array
    {
        return Post::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn($total) => (int) $total)
            ->all();
    }

    private function postCreationOverTime(string $interval, ?string $from, ?string $to): array
    {
        $periodExpression = "DATE_TRUNC('{$interval}', created_at)";

        return Post::query()
            ->selectRaw($periodExpression . ' as period_start')
            ->selectRaw('COUNT(*) as total')
            ->when($from, fn($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn($q) => $q->where('created_at', '<=', $to))
            ->groupByRaw($periodExpression)
            ->orderBy('period_start')
            ->get()
            ->map(fn($row) => [
                'period_start' => $row->period_start,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function averageCommentsPerPost(): float
    {
        $average = Comment::query()
            ->selectRaw('AVG(comment_count) as average')
            ->fromSub(
                Comment::query()
                    ->selectRaw('COUNT(*) as comment_count')
                    ->selectRaw('post_id')
                    ->groupBy('post_id'),
                'comment_stats'
            )
            ->value('average') ?? 0;

        return (float) round($average, 2);
    }

    private function topCommentedPosts(): array
    {
        return Post::query()
            ->select([
                'posts.id',
                'posts.title',
                DB::raw('COUNT(comments.id) as comments_count'),
            ])
            ->leftJoin('comments', 'comments.post_id', '=', 'posts.id')
            ->groupBy('posts.id', 'posts.title')
            ->orderByDesc('comments_count')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'id' => (int) $row->id,
                'title' => $row->title,
                'comments_count' => (int) $row->comments_count,
            ])
            ->all();
    }

    private function commentTotal(): int
    {
        return Comment::query()->count();
    }

    private function commentCountOverTime(string $interval, ?string $from, ?string $to): array
    {
        $periodExpression = "DATE_TRUNC('{$interval}', created_at)";

        return Comment::query()
            ->selectRaw($periodExpression . ' as period_start')
            ->selectRaw('COUNT(*) as total')
            ->when($from, fn($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn($q) => $q->where('created_at', '<=', $to))
            ->groupByRaw($periodExpression)
            ->orderBy('period_start')
            ->get()
            ->map(fn($row) => [
                'period_start' => $row->period_start,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function commentActivityByHour(): array
    {
        $hourExpression = 'EXTRACT(HOUR FROM created_at)';

        return Comment::query()
            ->selectRaw($hourExpression . ' as hour')
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw($hourExpression)
            ->orderBy('hour')
            ->get()
            ->map(fn($row) => [
                'hour' => (int) $row->hour,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function commentActivityByWeekday(): array
    {
        $weekdayExpression = 'EXTRACT(DOW FROM created_at)';

        return Comment::query()
            ->selectRaw($weekdayExpression . ' as weekday')
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw($weekdayExpression)
            ->orderBy('weekday')
            ->get()
            ->map(fn($row) => [
                'weekday' => (int) $row->weekday,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function userCountsByRole(): array
    {
        return collect(RoleEnum::cases())
            ->mapWithKeys(function (RoleEnum $role) {
                $count = User::role($role->value)->count();

                return [$role->value => (int) $count];
            })
            ->all();
    }

    private function topAuthors(): array
    {
        $topAuthors = Post::query()
            ->selectRaw('author_id, COUNT(*) as total')
            ->groupBy('author_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $userIds = $topAuthors->pluck('author_id')->toArray();
        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        return $topAuthors->map(function ($row) use ($users) {
            $userSummary = $users->get($row->author_id);
            if (!$userSummary) {
                $userSummary = null;
            }

            return [
                'user_id' => $row->author_id,
                'total' => $row->total,
                'user' => $userSummary,
            ];
        })->all();
    }

    private function topCommentators(): array
    {
        $topCommentators = Comment::query()
            ->selectRaw('author_id, COUNT(*) as total')
            ->groupBy('author_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $userIds = $topCommentators->pluck('author_id')->toArray();
        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        return $topCommentators->map(function ($row) use ($users) {
            $userSummary = $users->get($row->author_id);
            if (!$userSummary) {
                $userSummary = null;
            }

            return [
                'user_id' => $row->author_id,
                'total' => $row->total,
                'user' => $userSummary,
            ];
        })->all();

    }

}

