<?php

namespace App\Models;

use App\Enums\CreditType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** The ledger. Rows are only added; a mistake is fixed with an adjustment. */
class CreditTransaction extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Credit transactions cannot change.'));
        static::deleting(fn () => throw new LogicException('Credit transactions cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['type' => CreditType::class, 'balance_change' => 'integer', 'reserved_change' => 'integer', 'balance_after' => 'integer'];
    }

    /** As the person sees it: the effect on available credits, or the amount when it was already set aside. */
    public function signedAmount(): string
    {
        $amount = match ($this->type) {
            CreditType::Consumption => $this->balance_change,
            CreditType::Reservation, CreditType::Refund => -$this->reserved_change,
            default => $this->balance_change,
        };

        return ($amount > 0 ? '+' : '').number_format($amount);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function generation(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }
}
