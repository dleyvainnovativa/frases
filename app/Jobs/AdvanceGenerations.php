<?php

namespace App\Jobs;

use App\Models\AiGeneration;
use App\Services\AI\GenerationService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Moves the AI work of one document forward and schedules itself again while
 * some is left. The scheduler starts it again if a worker dies.
 */
class AdvanceGenerations implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $uniqueFor = 60;

    public function __construct(public int $documentId) {}

    public function uniqueId(): string
    {
        return (string) $this->documentId;
    }

    public function handle(GenerationService $generations): void
    {
        $generations->advanceDocument($this->documentId, limit: 10);

        if (AiGeneration::active()->where('document_id', $this->documentId)->exists()) {
            self::dispatch($this->documentId)->delay(4);
        }
    }

    /** Safety net for work whose job was lost. */
    public static function resume(): void
    {
        AiGeneration::active()->whereNotNull('document_id')->distinct()->pluck('document_id')->each(fn (int $id) => self::dispatch($id));
    }
}
