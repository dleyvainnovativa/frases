<?php

namespace App\Models;

use App\Enums\SuggestionKind;
use App\Enums\SuggestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Text from the model that waits for the person to use it or discard it. */
class AiSuggestion extends Model
{
    protected $attributes = ['status' => SuggestionStatus::Pending->value];

    protected function casts(): array
    {
        return ['kind' => SuggestionKind::class, 'status' => SuggestionStatus::class, 'content' => 'array', 'selection' => 'array'];
    }

    public function generation(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(DocumentSection::class, 'document_section_id');
    }
}
