<?php

namespace App\Services\AI;

use App\Enums\AiOperation;
use App\Enums\AnalysisDepth;
use App\Enums\GenerationStatus;
use App\Models\AiGeneration;

/**
 * Tells what an operation will probably cost, before it is asked for. The size of
 * the prompt is known; the length of the answer and of the model's hidden reasoning
 * is a guess until three real operations of the same kind replace it.
 */
class CostEstimator
{
    /** Tokens per character of Spanish text, and per word written inside the JSON answer. */
    private const PER_CHAR = 0.28;

    private const PER_WORD = 1.9;

    private const CHARS_PER_WORD = 6.3;

    /** Fixed instructions, answer format, title and phrases. */
    private const PROMPT_TOKENS = 1400;

    /** The most that PromptBuilder sends of each part. */
    private const LIMITS = ['document' => 60000, 'section' => 30000, 'selection' => 8000];

    private const REASONING_FACTOR = ['low' => 0.4, 'medium' => 1.0, 'high' => 2.5];

    /** What most sections have, for examples outside a real document. */
    public const TYPICAL = ['document' => 11000, 'section' => 2800, 'selection' => 450];

    public function __construct(private OpenAIService $openAi) {}

    /**
     * Dollars of each operation, as a fixed part plus a part per character read, so
     * the editor can add them up while the person writes. Null without a known price.
     *
     * @return ?array<string, array{fixed: float, document: float, section: float, selection: float}>
     */
    public function operations(AnalysisDepth $depth): ?array
    {
        $prices = $this->openAi->prices(config('ai.model'));

        if ($prices === null) {
            return null;
        }

        $input = $prices['input'] * OpenAIService::CACHE_WRITE / 1_000_000;
        $output = $prices['output'] / 1_000_000;
        $learned = $this->learned();
        $costs = [];

        foreach (AiOperation::cases() as $operation) {
            [$reads, $words, $rewrites, $reasoning] = $this->profile($operation, $depth);
            $known = $learned[$this->key($operation, $depth)] ?? null;
            $cost = ['fixed' => self::PROMPT_TOKENS * $input, 'document' => 0.0, 'section' => 0.0, 'selection' => 0.0];
            $cost['fixed'] += $output * ($known ?? $words * self::PER_WORD + $reasoning * (self::REASONING_FACTOR[config('ai.reasoning_effort')] ?? 1.0));
            $cost[$reads] += self::PER_CHAR * $input;

            if ($rewrites > 0 && $known === null) {
                $cost[$reads] += $rewrites * self::PER_WORD / self::CHARS_PER_WORD * $output;
            }

            $costs[$operation->value] = $cost;
        }

        return $costs;
    }

    /** @param  array{document: int, section: int, selection: int}  $chars */
    public function operation(AiOperation $operation, AnalysisDepth $depth, array $chars): ?float
    {
        $cost = $this->operations($depth)[$operation->value] ?? null;

        return $cost === null ? null : $this->total($cost, $chars);
    }

    /** A plan plus one text per perspective, a comparison when there are several, an introduction and conclusions. */
    public function study(int $perspectives, AnalysisDepth $depth, int $documentChars): ?float
    {
        $costs = $this->operations($depth);

        if ($costs === null) {
            return null;
        }

        $section = $depth->averageWords() * self::CHARS_PER_WORD;
        $write = fn (float $chars) => $this->total($costs[AiOperation::Generate->value], ['document' => $chars, 'section' => 0, 'selection' => 0]);
        $comparison = $perspectives > 1 ? 1 : 0;

        return $costs[AiOperation::Outline->value]['fixed']
            + $perspectives * $write($documentChars)
            + $comparison * $write($documentChars + $perspectives * $section)
            + 2 * $write($documentChars + ($perspectives + $comparison) * $section);
    }

    /** @return ?array<string, array<int, float>> By depth and number of perspectives */
    public function studies(int $documentChars, int $most = 12): ?array
    {
        if ($this->openAi->prices(config('ai.model')) === null) {
            return null;
        }

        return collect(AnalysisDepth::cases())->mapWithKeys(fn (AnalysisDepth $depth) => [
            $depth->value => collect(range(1, $most))->mapWithKeys(fn (int $count) => [$count => $this->study($count, $depth, $documentChars)])->all(),
        ])->all();
    }

    /** Costs are kept in dollars, as OpenAI charges them, and shown in pesos. */
    public static function format(?float $dollars): string
    {
        $pesos = $dollars * config('ai.pesos_per_dollar');

        return match (true) {
            $dollars === null => 'Sin precio',
            $pesos > 0 && $pesos < 0.01 => 'menos de $0.01 MXN',
            default => '$'.number_format($pesos, 2).' MXN',
        };
    }

    private function total(array $cost, array $chars): float
    {
        $total = $cost['fixed'];

        foreach (self::LIMITS as $part => $limit) {
            $total += $cost[$part] * min($chars[$part], $limit);
        }

        return $total;
    }

    /** @return array{0: string, 1: int, 2: float, 3: int} What it reads, words it writes, words per word read, and reasoning tokens */
    private function profile(AiOperation $operation, AnalysisDepth $depth): array
    {
        return match ($operation) {
            AiOperation::Outline => ['document', 220, 0, 1500],
            AiOperation::Generate => ['document', $depth->averageWords(), 0, ['brief' => 1500, 'standard' => 2000, 'deep' => 2800][$depth->value]],
            AiOperation::Expand => ['document', 250, 0, 1500],
            AiOperation::Arguments => ['document', 380, 0, 2000],
            AiOperation::References => ['document', 200, 0, 1500],
            AiOperation::Question => ['document', 200, 0, 1200],
            AiOperation::Review => ['document', 450, 0, 3500],
            AiOperation::Summarize => ['section', 130, 0, 900],
            AiOperation::Improve, AiOperation::Tone => ['section', 0, 1.0, 1300],
            AiOperation::SelectionExpand => ['selection', 0, 2.0, 900],
            AiOperation::SelectionSummarize => ['selection', 0, 0.5, 700],
            AiOperation::SelectionExplain => ['selection', 170, 0, 900],
            default => ['selection', 0, 1.0, 700],
        };
    }

    /** Average output of recent operations with the current model and effort. */
    private function learned(): array
    {
        return once(fn () => AiGeneration::where('status', GenerationStatus::Succeeded)->where('attempts', 1)->where('output_tokens', '>', 0)
            ->where('model', 'like', addcslashes(config('ai.model'), '%_\\').'%')->where('reasoning_effort', config('ai.reasoning_effort'))
            ->where('created_at', '>=', now()->subDays(90))->toBase()
            ->selectRaw("operation, json_unquote(json_extract(input, '$.depth')) as depth, avg(output_tokens) as average")
            ->groupBy('operation', 'depth')->havingRaw('count(*) >= 3')->get()
            ->mapWithKeys(fn ($row) => [$this->key(AiOperation::from($row->operation), AnalysisDepth::from($row->depth)) => (float) $row->average])->all());
    }

    private function key(AiOperation $operation, AnalysisDepth $depth): string
    {
        return "$operation->value:$depth->value";
    }
}
