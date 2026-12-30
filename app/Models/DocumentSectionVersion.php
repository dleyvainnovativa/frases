<?php

namespace App\Models;

use App\Enums\VersionReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSectionVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['content' => 'array', 'reason' => VersionReason::class];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(DocumentSection::class, 'document_section_id');
    }
}
