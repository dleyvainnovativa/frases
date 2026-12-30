<?php

namespace App\Models;

use App\Enums\AiOperation;
use App\Enums\GenerationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One operation asked of the model. Kept after its document is deleted. */
class AiGeneration extends Model
{
    protected $attributes = [
        'status' => GenerationStatus::Queued->value,
        'stage' => 1,
        'attempts' => 0,
        'input_tokens' => 0,
        'cached_tokens' => 0,
        'cache_write_tokens' => 0,
        'output_tokens' => 0,
        'reasoning_tokens' => 0,
    ];

    protected function casts(): array
    {
        return [
            'operation' => AiOperation::class,
            'status' => GenerationStatus::class,
            'input' => 'array',
            'result' => 'array',
            'api_cost' => 'decimal:6',
            'submitted_at' => 'datetime',
            'next_check_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function scopeDue(Builder $query): void
    {
        $query->whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])
            ->where(fn (Builder $query) => $query->whereNull('next_check_at')->orWhere('next_check_at', '<=', now()));
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', GenerationStatus::ACTIVE);
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiGenerationRun::class, 'ai_generation_run_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class)->withTrashed();
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(DocumentSection::class, 'document_section_id');
    }

    public function perspective(): BelongsTo
    {
        return $this->belongsTo(PhilosophicalPerspective::class, 'philosophical_perspective_id');
    }

    public function suggestion(): HasOne
    {
        return $this->hasOne(AiSuggestion::class);
    }

    /** Retries of the same step of a run share this key. */
    public function stepKey(): string
    {
        return $this->operation->value.':'.$this->document_section_id;
    }
}
