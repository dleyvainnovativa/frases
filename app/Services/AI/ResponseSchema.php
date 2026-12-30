<?php

namespace App\Services\AI;

/**
 * The JSON that the model must return. OpenAI's strict mode needs every field
 * listed as required and no extra ones, and it ignores length limits, so
 * ResponseValidator checks those.
 */
class ResponseSchema
{
    public const BASES = ['interpretation', 'documented_position', 'church_doctrine', 'conclusion'];

    public static function blocks(): array
    {
        $text = ['type' => 'string'];
        $texts = ['type' => 'array', 'items' => $text];

        return self::object(['blocks' => ['type' => 'array', 'items' => ['anyOf' => [
            self::block(['paragraph'], ['basis' => ['type' => 'string', 'enum' => self::BASES], 'text' => $text]),
            self::block(['heading'], ['level' => ['type' => 'integer', 'enum' => [1, 2]], 'text' => $text]),
            self::block(['bullet_list', 'ordered_list'], ['items' => $texts]),
            self::block(['quotation'], ['text' => $text, 'source' => $text]),
            self::block(['table'], ['header' => $texts, 'rows' => ['type' => 'array', 'items' => $texts]]),
            self::block(['reference'], ['author' => $text, 'work' => $text, 'relevance' => $text]),
        ]]]]);
    }

    public static function outline(): array
    {
        return self::object([
            'thesis' => ['type' => 'string'],
            'sections' => ['type' => 'array', 'items' => self::object([
                'title' => ['type' => 'string'],
                'guidance' => ['type' => 'string'],
            ])],
        ]);
    }

    private static function block(array $types, array $properties): array
    {
        return self::object(['type' => ['type' => 'string', 'enum' => $types], ...$properties]);
    }

    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }
}
