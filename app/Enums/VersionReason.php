<?php

namespace App\Enums;

enum VersionReason: string
{
    case Checkpoint = 'checkpoint';
    case Manual = 'manual';
    case BeforeRestore = 'before_restore';
    case BeforeAi = 'before_ai';
    case AiText = 'ai_text';
    case Review = 'review';
    case Publication = 'publication';

    public function label(): string
    {
        return match ($this) {
            self::Checkpoint => 'Copia automática',
            self::Manual => 'Versión guardada',
            self::BeforeRestore => 'Antes de recuperar otra versión',
            self::BeforeAi => 'Antes de usar el texto de la IA',
            self::AiText => 'Texto de la IA',
            self::Review => 'Enviada a revisión',
            self::Publication => 'Publicada',
        };
    }
}
