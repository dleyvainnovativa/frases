<?php

namespace App\Enums;

enum SectionStatus: string
{
    case Ready = 'ready';
    case Queued = 'queued';
    case Generating = 'generating';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Lista',
            self::Queued => 'En espera',
            self::Generating => 'Generando',
            self::Failed => 'Con error',
        };
    }
}
