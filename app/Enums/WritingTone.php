<?php

namespace App\Enums;

enum WritingTone: string
{
    case Reflective = 'reflective';
    case Academic = 'academic';
    case Plain = 'plain';

    public function label(): string
    {
        return match ($this) {
            self::Reflective => 'Reflexivo',
            self::Academic => 'Académico',
            self::Plain => 'Sencillo',
        };
    }

    public function instructions(): string
    {
        return match ($this) {
            self::Reflective => 'Tono reflexivo y sereno, en prosa cuidada, que invite a pensar sin sermonear.',
            self::Academic => 'Tono académico, con precisión conceptual y terminología filosófica explicada al usarla.',
            self::Plain => 'Tono sencillo y claro, para lectores sin formación filosófica, sin perder exactitud.',
        };
    }
}
