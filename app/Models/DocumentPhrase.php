<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['position', 'text', 'author', 'source'])]
class DocumentPhrase extends Model
{
    protected $touches = ['document'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
