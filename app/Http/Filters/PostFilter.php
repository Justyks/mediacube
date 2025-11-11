<?php

namespace App\Http\Filters;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PostFilter extends QueryFilter
{
    private const SORTABLE_FIELDS = ['published_at', 'title', 'created_at'];

    public function apply(Builder $builder): Builder
    {
        $builder = parent::apply($builder);

        $this->applySorting();

        return $builder;
    }

    public function status(string $status): void
    {
        $this->builder->where('status', $status);
    }

    public function q(string $search): void
    {
        $normalized = mb_strtolower($search);

        $this->builder->where(function (Builder $query) use ($normalized) {
            $query->whereRaw('LOWER(title) LIKE ?', ['%'.$normalized.'%'])
                ->orWhereRaw('LOWER(body) LIKE ?', ['%'.$normalized.'%']);
        });
    }

    public function publishedFrom(string $from): void
    {
        $this->builder->where('published_at', '>=', $from);
    }

    public function publishedTo(string $to): void
    {
        $this->builder->where('published_at', '<=', $to);
    }

    private function applySorting(): void
    {
        $sortField = $this->request->input('sort', 'published_at');

        if (! in_array($sortField, self::SORTABLE_FIELDS, true)) {
            throw ValidationException::withMessages([
                'sort' => ['Недопустимое поле сортировки.'],
            ]);
        }

        $sortDirection = strtolower((string) $this->request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $this->builder->orderBy($sortField, $sortDirection);
    }
}


