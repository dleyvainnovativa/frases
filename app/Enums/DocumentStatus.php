<?php

namespace App\Enums;

/**
 * Editorial workflow only. Generation progress and publication are stored
 * separately, so a published document can have a draft under revision.
 */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::InReview => 'En revisión',
            self::Archived => 'Archivado',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft => [self::InReview, self::Archived],
            self::InReview => [self::Draft],
            self::Archived => [self::Draft],
        }, true);
    }
}
