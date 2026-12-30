<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['fingerprint', 'type', 'message', 'place', 'path', 'times', 'last_seen_at'])]
class SystemError extends Model
{
    protected function casts(): array
    {
        return ['times' => 'integer', 'alerted_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }
}
