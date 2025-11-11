<?php

namespace App\Enums;

enum PostStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';

    public function isPublished(): bool
    {
        return $this === self::PUBLISHED;
    }
}


