<?php

namespace App\Enums;

enum AnalysisDepth: string
{
    case Brief = 'brief';
    case Standard = 'standard';
    case Deep = 'deep';

    public function label(): string
    {
        return match ($this) {
            self::Brief => 'Breve',
            self::Standard => 'Media',
            self::Deep => 'Profunda',
        };
    }

    /** The middle of words(), to estimate costs. */
    public function averageWords(): int
    {
        return match ($this) {
            self::Brief => 200,
            self::Standard => 450,
            self::Deep => 850,
        };
    }

    /** Length asked of the model for one section. */
    public function words(): string
    {
        return match ($this) {
            self::Brief => 'entre 150 y 250 palabras',
            self::Standard => 'entre 350 y 550 palabras',
            self::Deep => 'entre 700 y 1000 palabras',
        };
    }
}
