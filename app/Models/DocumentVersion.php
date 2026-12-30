<?php

namespace App\Models;

use App\Enums\VersionReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'reason' => VersionReason::class];
    }

    /** @return array<int> Images that this version shows */
    public function assetIds(): array
    {
        $ids = [];
        $snapshot = $this->snapshot;
        array_walk_recursive($snapshot, function ($value, $key) use (&$ids) {
            if ($key === 'assetId') {
                $ids[] = (int) $value;
            }
        });

        return array_values(array_unique($ids));
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
