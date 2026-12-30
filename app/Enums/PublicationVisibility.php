<?php

namespace App\Enums;

enum PublicationVisibility: string
{
    case Public = 'public';
    case Unlisted = 'unlisted';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Todos',
            self::Unlisted => 'Solo quien tenga el enlace',
            self::Private => 'Nadie más',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Public => 'Aparece en la página de estudios y en los buscadores.',
            self::Unlisted => 'No aparece en la página de estudios ni en los buscadores.',
            self::Private => 'El artículo se retira. Puede volver a mostrarlo cuando quiera.',
        };
    }
}
