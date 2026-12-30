<?php

namespace App\Models;

use App\Enums\SectionStatus;
use App\Enums\SectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['philosophical_perspective_id', 'type', 'title', 'position', 'content', 'settings'])]
class DocumentSection extends Model
{
    use SoftDeletes;

    protected $touches = ['document'];

    protected $attributes = [
        'type' => SectionType::Custom->value,
        'status' => SectionStatus::Ready->value,
        'revision' => 1,
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
    ];

    protected function casts(): array
    {
        return [
            'type' => SectionType::class,
            'status' => SectionStatus::class,
            'content' => 'array',
            'settings' => 'array',
            'revision' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentSectionVersion::class)->latest('id');
    }

    /** The phrases live in document_phrases; this section only shows them. */
    public function showsPhrases(): bool
    {
        return $this->type === SectionType::CentralPhrase;
    }

    public function perspective(): BelongsTo
    {
        return $this->belongsTo(PhilosophicalPerspective::class, 'philosophical_perspective_id');
    }
}
