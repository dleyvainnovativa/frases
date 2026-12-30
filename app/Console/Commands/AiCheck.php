<?php

namespace App\Console\Commands;

use App\Exceptions\AiException;
use App\Services\AI\ContentConverter;
use App\Services\AI\CostEstimator;
use App\Services\AI\OpenAIService;
use App\Services\AI\ResponseSchema;
use App\Services\AI\ResponseValidator;
use App\Services\Editor\TextExtractor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;

#[Signature('app:ai-check')]
#[Description('Send one small real request to OpenAI and show the answer, tokens and cost')]
class AiCheck extends Command
{
    public function handle(OpenAIService $openAi, ResponseValidator $validator, ContentConverter $converter, TextExtractor $extractor): int
    {
        try {
            $this->line('Model: '.config('ai.model'));
            $response = $openAi->submit([
                'instructions' => 'Escribe en español de México. Responde solo con el JSON del esquema: un bloque «paragraph» de una oración.',
                'input' => json_encode(['pregunta' => '¿Qué es la prudencia para Aristóteles?'], JSON_UNESCAPED_UNICODE),
                'schema_name' => 'contenido',
                'schema' => ResponseSchema::blocks(),
            ], hash('sha256', 'ai-check'));

            for ($second = 0; in_array($response['status'], ['queued', 'in_progress'], true) && $second < 120; $second += 2) {
                Sleep::for(2)->seconds();
                $response = $openAi->retrieve($response['id']);
            }

            $data = $validator->validate($response, isOutline: false);
            $usage = $response['usage'];
            $cost = $openAi->cost($response['model'], $usage['input_tokens'], $usage['input_tokens_details']['cached_tokens'] ?? 0, $usage['input_tokens_details']['cache_write_tokens'] ?? 0, $usage['output_tokens']);

            $this->info($extractor->text($converter->toEditor($data['blocks'])));
            $this->line("Tokens: {$usage['input_tokens']} in, {$usage['output_tokens']} out");
            $this->line('Cost: '.($cost === null ? 'unknown, add the model to config/ai.php' : CostEstimator::format($cost).' (US$'.number_format($cost, 6).')'));

            return self::SUCCESS;
        } catch (AiException $e) {
            $this->error("Failed: $e->reason. Details are in storage/logs/laravel.log.");

            return self::FAILURE;
        }
    }
}
