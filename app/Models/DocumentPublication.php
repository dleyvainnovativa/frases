<?php

namespace App\Models;

use App\Enums\PublicationVisibility;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** The article that readers see: a fixed version of a document, not its draft. */
class DocumentPublication extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'visibility' => PublicationVisibility::class,
            'allows_pdf' => 'boolean',
            'first_published_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function perspectives(): BelongsToMany
    {
        return $this->belongsToMany(PhilosophicalPerspective::class, 'perspective_publication');
    }

    /** Listed in the library. Documents in the trash disappear with their article. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('visibility', PublicationVisibility::Public)->whereHas('document');
    }

    public function isVisible(): bool
    {
        return $this->visibility !== PublicationVisibility::Private;
    }

    public function url(): string
    {
        return route('library.show', $this);
    }
}
