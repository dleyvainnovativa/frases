<?php

namespace App\Enums;

enum GenerationStatus: string
{
    case Waiting = 'waiting';
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public const ACTIVE = [self::Waiting, self::Queued, self::Running];

    public function isActive(): bool
    {
        return in_array($this, self::ACTIVE, true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Waiting, self::Queued => 'En espera',
            self::Running => 'En proceso',
            self::Succeeded => 'Terminada',
            self::Failed => 'Con error',
            self::Cancelled => 'Detenida',
        };
    }
}
