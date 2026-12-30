<?php

namespace App\Services\AI;

use App\Exceptions\AiException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Nothing the model returns is used before passing through here. */
class ResponseValidator
{
    /** Checks a finished response and returns its decoded JSON. */
    public function validate(array $response, bool $isOutline): array
    {
        if ($response['status'] !== 'completed') {
            throw AiException::unusable(match (true) {
                ($response['incomplete_details']['reason'] ?? null) === 'content_filter' => 'content_filter',
                $response['status'] === 'incomplete' => 'incomplete',
                default => 'failed',
            });
        }

        $data = json_decode($this->text($response), true);

        if (! is_array($data)) {
            throw AiException::unusable('invalid_json');
        }

        $data = $this->clean($data);
        $validator = Validator::make($data, $isOutline ? $this->outlineRules() : $this->blockRules());

        if ($validator->fails()) {
            throw AiException::unusable('invalid_content');
        }

        return $data;
    }

    private function text(array $response): string
    {
        $text = '';

        foreach ($response['output'] ?? [] as $item) {
            foreach (($item['type'] ?? null) === 'message' ? $item['content'] ?? [] : [] as $part) {
                if ($part['type'] === 'refusal') {
                    throw new AiException('refusal', 'La IA no quiso responder a esta petición. Cambie el texto o la pregunta e inténtelo de nuevo.');
                }

                $text .= $part['text'] ?? '';
            }
        }

        return $text;
    }

    /** Models sometimes leak control characters or words in other scripts into valid JSON. */
    private function clean(array $data): array
    {
        array_walk_recursive($data, function (mixed &$value) {
            if (! is_string($value)) {
                return;
            }

            if (preg_match('/[^\p{Latin}\p{Greek}\p{Common}\p{Inherited}]|[\x{FFFD}\x00-\x08\x0B\x0C\x0E-\x1F]/u', $value) !== 0) {
                throw AiException::unusable('garbled');
            }

            $value = trim($value);
        });

        return $data;
    }

    private function outlineRules(): array
    {
        return [
            'thesis' => ['required', 'string', 'max:3000'],
            'sections' => ['present', 'array', 'max:40'],
            'sections.*.title' => ['required', 'string', 'max:300'],
            'sections.*.guidance' => ['required', 'string', 'max:3000'],
        ];
    }

    private function blockRules(): array
    {
        $when = fn (string $types) => "required_if:blocks.*.type,$types";
        $text = ['string', 'max:12000'];

        return [
            'blocks' => ['required', 'array', 'max:200'],
            'blocks.*.type' => ['required', Rule::in(['paragraph', 'heading', 'bullet_list', 'ordered_list', 'quotation', 'table', 'reference'])],
            'blocks.*.text' => [$when('paragraph,heading,quotation'), ...$text],
            'blocks.*.basis' => [$when('paragraph'), Rule::in(ResponseSchema::BASES)],
            'blocks.*.level' => [$when('heading'), 'integer'],
            'blocks.*.items' => [$when('bullet_list,ordered_list'), 'array', 'max:100'],
            'blocks.*.items.*' => ['required', ...$text],
            'blocks.*.source' => ['nullable', ...$text],
            'blocks.*.header' => [$when('table'), 'array', 'max:12'],
            'blocks.*.header.*' => ['nullable', ...$text],
            'blocks.*.rows' => [$when('table'), 'array', 'max:100'],
            'blocks.*.rows.*' => ['array', 'max:12'],
            'blocks.*.rows.*.*' => ['nullable', ...$text],
            'blocks.*.work' => [$when('reference'), ...$text],
            'blocks.*.author' => ['nullable', ...$text],
            'blocks.*.relevance' => ['nullable', ...$text],
        ];
    }
}
