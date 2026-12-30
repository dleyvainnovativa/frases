<?php

namespace App\Exceptions;

use RuntimeException;

/** A failed call or an unusable answer. The message is shown to the person. */
class AiException extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message, public readonly bool $retryable = false)
    {
        parent::__construct($message);
    }

    public static function unavailable(string $reason): self
    {
        return new self($reason, 'El servicio de IA no respondió. Inténtelo de nuevo más tarde.', retryable: true);
    }

    public static function unusable(string $reason): self
    {
        return new self($reason, 'La IA entregó una respuesta que no se pudo usar. Inténtelo de nuevo.', retryable: true);
    }

    public static function misconfigured(string $reason): self
    {
        return new self($reason, 'El asistente de IA no está disponible. Avise a su administrador.');
    }
}
