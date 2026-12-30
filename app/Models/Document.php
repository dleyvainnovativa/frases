<?php

namespace App\Models;

use App\Enums\AnalysisMode;
use App\Enums\DocumentStatus;
use App\Enums\PaperSize;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'document_template_id', 'title', 'slug', 'description', 'analysis_mode', 'settings'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => DocumentStatus::Draft->value,
        'analysis_mode' => AnalysisMode::Individual->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'analysis_mode' => AnalysisMode::class,
            'settings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function phrases(): HasMany
    {
        return $this->hasMany(DocumentPhrase::class)->orderBy('position');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(DocumentSection::class)->orderBy('position');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->latest('number');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(DocumentAsset::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AiGenerationRun::class)->latest('id');
    }

    public function generations(): HasMany
    {
        return $this->hasMany(AiGeneration::class);
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(AiSuggestion::class);
    }

    public function publication(): HasOne
    {
        return $this->hasOne(DocumentPublication::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class)->latest('id');
    }

    /** @return array{style: string, paper: string, cover: bool, contents: bool} */
    public function printSettings(): array
    {
        return [...['style' => 'reflexivo', 'paper' => PaperSize::Letter->value, 'cover' => true, 'contents' => true], ...$this->settings['print'] ?? []];
    }

    public function isInReview(): bool
    {
        return $this->status === DocumentStatus::InReview;
    }

    public function isArchived(): bool
    {
        return $this->status === DocumentStatus::Archived;
    }

    public function perspectives(): BelongsToMany
    {
        return $this->belongsToMany(PhilosophicalPerspective::class, 'document_perspective')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }
}
