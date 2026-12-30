<?php

namespace Tests\Feature;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/** Answers OpenAI's API in memory. No test reaches the network. */
trait FakesOpenAI
{
    /** @var array<Request> */
    protected array $submitted = [];

    /** Receives the decoded request and its number; returns a string of JSON or a whole response. */
    protected ?Closure $answer = null;

    protected function fakeOpenAI(): void
    {
        Queue::fake();
        config(['ai.key' => 'test-key', 'ai.model' => 'gpt-6.2-sol']);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/cancel')) {
                return Http::response(['id' => 'x', 'status' => 'cancelled']);
            }

            if ($request->method() === 'POST') {
                $this->submitted[] = $request;

                return Http::response(['id' => 'resp_'.count($this->submitted), 'status' => 'queued', 'model' => 'gpt-6.2-sol']);
            }

            $number = (int) substr($request->url(), strrpos($request->url(), '_') + 1);
            $body = $this->submitted[$number - 1]->data();
            $answer = $this->answer ? ($this->answer)($body, $number) : null;
            $answer ??= $body['text']['format']['name'] === 'plan_del_estudio'
                ? json_encode(['thesis' => 'La tesis', 'sections' => [['title' => 'A', 'guidance' => 'B']]])
                : $this->blocks("Texto $number");

            return is_string($answer) ? Http::response($this->completed($answer)) : $answer;
        });
    }

    protected function blocks(string $text): string
    {
        return json_encode(['blocks' => [['type' => 'paragraph', 'basis' => 'interpretation', 'text' => $text]]]);
    }

    protected function completed(string $text, array $extra = []): array
    {
        return [
            'id' => 'resp', 'status' => 'completed', 'model' => 'gpt-6.2-sol',
            'output' => [['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $text]]]],
            'usage' => ['input_tokens' => 1000, 'input_tokens_details' => ['cached_tokens' => 200], 'output_tokens' => 500],
            ...$extra,
        ];
    }
}
