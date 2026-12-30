<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'position'])]
class Category extends Model
{
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(DocumentPublication::class);
    }
}
