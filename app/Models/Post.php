<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use App\Policies\PostPolicy;

#[UsePolicy(PostPolicy::class)]
class Post extends Model
{
    use HasFactory, Filterable;

    protected $fillable = [
        'title',
        'body',
        'author_id',
        'published_at',
        'status',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'status' => PostStatus::class,
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function lastComment(): HasOne
    {
        return $this->hasOne(Comment::class)->latestOfMany();
    }

    public static function isPublishedStatus(mixed $status): bool
    {
        if ($status instanceof PostStatus) {
            return $status->isPublished();
        }

        if (is_string($status)) {
            return $status === PostStatus::PUBLISHED->value;
        }

        return false;
    }

    public function isPublished(): bool
    {
        return self::isPublishedStatus($this->status);
    }
}

