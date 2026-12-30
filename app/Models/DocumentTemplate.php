<?php

namespace App\Models;

use App\Enums\TemplateKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kind', 'slug', 'name', 'description', 'config', 'position', 'enabled'])]
class DocumentTemplate extends Model
{
    protected function casts(): array
    {
        return ['kind' => TemplateKind::class, 'config' => 'array', 'enabled' => 'boolean'];
    }

    #[Scope]
    protected function available(Builder $query, TemplateKind $kind): void
    {
        $query->where('kind', $kind)->where('enabled', true)->orderBy('position')->orderBy('id');
    }
}
