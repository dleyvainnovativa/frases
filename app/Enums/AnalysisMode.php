<?php

namespace App\Enums;

enum AnalysisMode: string
{
    case Individual = 'individual';
    case Comparative = 'comparative';
    case Integrated = 'integrated';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::Comparative => 'Comparativo',
            self::Integrated => 'Integrado',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Individual => 'Cada frase se analiza por separado.',
            self::Comparative => 'Se buscan semejanzas y diferencias entre las frases.',
            self::Integrated => 'Las frases se reúnen en un solo estudio.',
        };
    }
}
