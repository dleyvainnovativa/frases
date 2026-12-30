<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Author = 'author';
    case Reviewer = 'reviewer';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrador',
            self::Author => 'Autor',
            self::Reviewer => 'Revisor',
        };
    }
}
