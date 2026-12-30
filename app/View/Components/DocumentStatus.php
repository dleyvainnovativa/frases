<?php

namespace App\View\Components;

use App\Models\Document;
use App\Services\Documents\PublicationService;
use Illuminate\View\Component;

/**
 * One label out of three separate facts: workflow, generation and publication.
 * Expects the relations publication.version, phrases and sections, and is_generating.
 */
class DocumentStatus extends Component
{
    public string $label;

    public function __construct(Document $document, PublicationService $publications)
    {
        $published = (bool) $document->publication?->isVisible();

        $this->label = match (true) {
            $document->is_generating => 'Generando',
            $document->isInReview() => $published ? 'Publicado, con cambios en revisión' : 'En revisión',
            $document->isArchived() => $published ? 'Archivado, con artículo publicado' : 'Archivado',
            $published => $publications->hasChanges($document) ? 'Publicado, con cambios en borrador' : 'Publicado',
            default => $document->status->label(),
        };
    }

    public function render(): string
    {
        return '{{ $label }}';
    }
}
