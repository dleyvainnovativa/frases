<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class InsufficientCreditsException extends RuntimeException
{
    public function __construct(int $needed, int $available)
    {
        parent::__construct("Esta acción cuesta $needed créditos y usted tiene $available. Pida más créditos a su administrador.");
    }

    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
