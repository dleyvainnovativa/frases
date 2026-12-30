<?php

namespace App\Enums;

enum PaperSize: string
{
    case Letter = 'letter';
    case A4 = 'a4';

    public function label(): string
    {
        return match ($this) {
            self::Letter => 'Carta',
            self::A4 => 'A4',
        };
    }
}
