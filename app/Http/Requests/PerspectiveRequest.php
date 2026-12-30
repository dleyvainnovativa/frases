<?php

namespace App\Http\Requests;

use App\Models\PhilosophicalPerspective;
use Illuminate\Foundation\Http\FormRequest;

class PerspectiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perspective = $this->route('perspective');

        return $perspective ? $this->user()->can('update', $perspective) : $this->user()->can('create', PhilosophicalPerspective::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'ai_instructions' => ['required', 'string', 'max:5000'],
            'objectives' => ['required', 'string', 'max:3000'],
            'recommended_sources' => ['nullable', 'string', 'max:3000'],
            'position' => ['required', 'integer', 'between:1,999'],
            'enabled' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'description' => 'descripción', 'ai_instructions' => 'instrucciones para la IA',
            'objectives' => 'objetivos', 'recommended_sources' => 'fuentes recomendadas', 'position' => 'orden',
        ];
    }

    /** Lists are written one per line. */
    public function perspective(): array
    {
        $lines = fn (?string $text) => array_values(array_filter(array_map(trim(...), preg_split('/\R/', (string) $text)), filled(...)));

        return [
            ...$this->safe(['name', 'description', 'ai_instructions', 'position']),
            'objectives' => $lines($this->validated('objectives')),
            'recommended_sources' => $lines($this->validated('recommended_sources')),
            'enabled' => $this->boolean('enabled'),
        ];
    }
}
