<?php

namespace App\Exceptions;

use App\Http\Resources\SectionResource;
use App\Models\DocumentSection;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The section changed after the client last read it. */
class StaleSectionException extends RuntimeException
{
    public function __construct(public readonly DocumentSection $section)
    {
        parent::__construct('Stale section revision.');
    }

    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => 'Esta sección cambió en otra ventana.', 'section' => new SectionResource($this->section)], 409);
    }
}
