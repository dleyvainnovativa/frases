<?php

namespace App\Services\AI;

use App\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only code that talks to OpenAI. Responses run in background mode: we send
 * the request, keep its id and ask for the result later. A long answer therefore
 * never holds a PHP process, and a killed worker never pays for the same text twice.
 */
class OpenAIService
{
    /** OpenAI caches long prompts by itself and bills those tokens at 1.25 times the input price. */
    public const CACHE_WRITE = 1.25;

    public function isConfigured(): bool
    {
        return filled(config('ai.key'));
    }

    /** @param  array{instructions: string, input: string, schema_name: string, schema: array}  $prompt */
    public function submit(array $prompt, string $safetyIdentifier): array
    {
        return $this->send(fn (PendingRequest $http) => $http->post('/responses', [
            'model' => config('ai.model'),
            'background' => true,
            'store' => false,
            'instructions' => $prompt['instructions'],
            'input' => [['role' => 'user', 'content' => $prompt['input']]],
            'reasoning' => ['effort' => config('ai.reasoning_effort')],
            'max_output_tokens' => config('ai.max_output_tokens'),
            'safety_identifier' => $safetyIdentifier,
            'text' => ['format' => [
                'type' => 'json_schema',
                'name' => $prompt['schema_name'],
                'strict' => true,
                'schema' => $prompt['schema'],
            ]],
        ]));
    }

    public function retrieve(string $responseId): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get('/responses/'.rawurlencode($responseId)));
    }

    /** Best effort. The answer tells what was used until then, when OpenAI reports it. */
    public function cancel(string $responseId): ?array
    {
        try {
            return $this->send(fn (PendingRequest $http) => $http->post('/responses/'.rawurlencode($responseId).'/cancel'));
        } catch (AiException $e) {
            Log::info('OpenAI response could not be cancelled.', ['response_id' => $responseId, 'reason' => $e->reason]);

            return null;
        }
    }

    /** US dollars, or null when the model has no configured price. Each input token is new, cached or written to the cache. */
    public function cost(string $model, int $input, int $cached, int $written, int $output): ?float
    {
        $prices = $this->prices($model);

        return $prices === null ? null
            : (($input - $cached - $written) * $prices['input'] + $written * $prices['input'] * self::CACHE_WRITE + $cached * $prices['cached'] + $output * $prices['output']) / 1_000_000;
    }

    /** @return ?array{input: float, cached: float, output: float} */
    public function prices(string $model): ?array
    {
        // A dated snapshot, such as "name-2026-12-01", costs the same as its model.
        return config('ai.prices')[preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model)] ?? null;
    }

    /** @param  callable(PendingRequest): Response  $request */
    private function send(callable $request): array
    {
        if (! $this->isConfigured()) {
            throw AiException::misconfigured('not_configured');
        }

        try {
            $response = $request(Http::baseUrl(config('ai.url'))->withToken(config('ai.key'))->acceptJson()->connectTimeout(5)->timeout(25));
        } catch (ConnectionException $e) {
            Log::warning('OpenAI could not be reached.', ['message' => $e->getMessage()]);

            throw AiException::unavailable('connection');
        }

        if ($response->successful() && is_string($response->json('id'))) {
            return $response->json();
        }

        $code = $response->json('error.code') ?? $response->json('error.type');
        $context = ['status' => $response->status(), 'code' => $code, 'message' => $response->json('error.message'), 'request_id' => $response->header('x-request-id')];

        if (in_array($response->status(), [401, 403], true) || $code === 'insufficient_quota') {
            Log::critical('OpenAI refused the account or its quota.', $context);
            throw AiException::misconfigured($code === 'insufficient_quota' ? 'quota' : 'credentials');
        }

        if ($response->status() === 404 && $response->transferStats?->getRequest()->getMethod() === 'GET') {
            throw AiException::unavailable('expired');
        }

        if ($response->status() === 429 || $response->serverError() || $response->successful()) {
            Log::warning('OpenAI is not available.', $context);
            throw AiException::unavailable($response->status() === 429 ? 'rate_limit' : 'server');
        }

        Log::error('OpenAI rejected the request.', $context);
        throw AiException::misconfigured('rejected');
    }
}
