<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'description', 'ai_instructions', 'objectives', 'recommended_sources', 'enabled', 'position', 'prompt_version'])]
class PhilosophicalPerspective extends Model
{
    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'recommended_sources' => 'array',
            'enabled' => 'boolean',
        ];
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'document_perspective')->withPivot('position')->withTimestamps();
    }

    public function scopeEnabled(Builder $query): void
    {
        $query->where('enabled', true)->orderBy('position');
    }

    public function publications(): BelongsToMany
    {
        return $this->belongsToMany(DocumentPublication::class, 'perspective_publication');
    }
}
