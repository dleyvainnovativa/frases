<?php

namespace App\Services\Credits;

use App\Enums\CreditType;
use App\Exceptions\InsufficientCreditsException;
use App\Models\AiGeneration;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The only code that changes credit totals. Every change is a ledger row with a unique key. */
class CreditService
{
    /** A positive amount assigns credits; a negative one is recorded as an adjustment. */
    public function assign(User $user, int $amount, User $by, ?string $note, string $key): void
    {
        $this->record($user->id, $amount > 0 ? CreditType::Assignment : CreditType::Adjustment, $amount, 0, "assign:$key", ['created_by' => $by->id, 'note' => $note]);
    }

    public function reserve(AiGeneration $generation): void
    {
        $this->record($generation->user_id, CreditType::Reservation, 0, $generation->credits, "reserve:$generation->id", ['ai_generation_id' => $generation->id]);
    }

    public function charge(AiGeneration $generation): void
    {
        $this->settle($generation, CreditType::Consumption, -$generation->credits);
    }

    public function refund(AiGeneration $generation): void
    {
        $this->settle($generation, CreditType::Refund, 0);
    }

    /** Charging and refunding share one key, so only the first outcome counts. */
    private function settle(AiGeneration $generation, CreditType $type, int $balanceChange): void
    {
        $this->record($generation->user_id, $type, $balanceChange, -$generation->credits, "settle:$generation->id", ['ai_generation_id' => $generation->id]);
    }

    private function record(int $userId, CreditType $type, int $balanceChange, int $reservedChange, string $key, array $details): void
    {
        DB::transaction(function () use ($userId, $type, $balanceChange, $reservedChange, $key, $details) {
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();

            if (CreditTransaction::where('idempotency_key', $key)->exists()) {
                return;
            }

            $available = $user->availableCredits();
            $change = $balanceChange - $reservedChange;

            if ($available + $change < 0) {
                throw new InsufficientCreditsException(-$change, $available);
            }

            $user->forceFill([
                'credit_balance' => $user->credit_balance + $balanceChange,
                'credit_reserved' => $user->credit_reserved + $reservedChange,
            ])->save();

            CreditTransaction::forceCreate([
                ...$details,
                'user_id' => $userId,
                'type' => $type,
                'balance_change' => $balanceChange,
                'reserved_change' => $reservedChange,
                'balance_after' => $user->credit_balance,
                'idempotency_key' => $key,
            ]);
        });
    }
}
