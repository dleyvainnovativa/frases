<?php

namespace App\Services\AI;

use App\Enums\GenerationStatus;
use App\Models\AiGeneration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Tokens and dollars of one month, of one person or of everyone. */
class UsageReport
{
    private const SUMS = 'count(*) as operations, coalesce(sum(ai_generations.status = ?), 0) as failed, coalesce(sum(input_tokens), 0) as input, coalesce(sum(output_tokens), 0) as output, coalesce(sum(api_cost), 0) as cost';

    public readonly string $month;

    private Carbon $start;

    /** @param  ?string  $month  Such as 2026-12. Anything else means the current one. */
    public function __construct(?string $month, private ?User $user = null)
    {
        $this->month = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) $month) ? $month : now()->format('Y-m');
        $this->start = now()->createFromFormat('!Y-m', $this->month);
    }

    public function query(): Builder
    {
        return AiGeneration::query()->where('ai_generations.created_at', '>=', $this->start)->where('ai_generations.created_at', '<', $this->start->copy()->addMonth())
            ->when($this->user, fn ($query, $user) => $query->where('ai_generations.user_id', $user->id));
    }

    public function totals(): object
    {
        return $this->query()->toBase()->selectRaw(self::SUMS, [GenerationStatus::Failed->value])->first();
    }

    public function people(): Collection
    {
        return $this->grouped('users', 'user_id', 'users.name');
    }

    public function documents(): Collection
    {
        $rows = $this->grouped('documents', 'document_id', 'documents.title');
        $totals = AiGeneration::whereIn('document_id', $rows->pluck('id'))->toBase()->selectRaw('document_id, sum(api_cost) as cost')->groupBy('document_id')->pluck('cost', 'document_id');

        return $rows->each(fn ($row) => $row->all_time = (float) ($totals[$row->id] ?? 0));
    }

    public function models(): Collection
    {
        return $this->query()->toBase()->whereNotNull('model')->selectRaw('model as label, '.self::SUMS, [GenerationStatus::Failed->value])
            ->groupBy('model')->orderByDesc('cost')->get();
    }

    private function grouped(string $table, string $key, string $label): Collection
    {
        return $this->query()->toBase()->join($table, "$table.id", '=', "ai_generations.$key")
            ->selectRaw("$table.id as id, $label as label, ".self::SUMS, [GenerationStatus::Failed->value])
            ->groupBy("$table.id", $label)->orderByDesc('cost')->limit(50)->get();
    }
}
