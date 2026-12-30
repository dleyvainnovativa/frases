<?php

namespace App\Models;

use App\Enums\RunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One full study: several generations in stages. */
class AiGenerationRun extends Model
{
    protected $attributes = ['status' => RunStatus::Running->value];

    protected function casts(): array
    {
        return ['status' => RunStatus::class, 'settings' => 'array', 'finished_at' => 'datetime', 'dismissed_at' => 'datetime'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function generations(): HasMany
    {
        return $this->hasMany(AiGeneration::class)->orderBy('id');
    }
}
