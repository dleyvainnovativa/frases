<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    public const EFFORTS = ['low' => 'Bajo', 'medium' => 'Medio', 'high' => 'Alto'];

    public function authorize(): bool
    {
        return $this->user()->can('administer');
    }

    /** Price rows left without a model are ignored, which is also how a model is removed. */
    protected function prepareForValidation(): void
    {
        $this->merge(['prices' => collect($this->input('prices'))->filter(fn ($row) => is_array($row) && filled($row['model'] ?? null))->values()->all()]);
    }

    public function rules(): array
    {
        $price = ['required', 'numeric', 'between:0,10000'];

        return [
            'name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'alert_email' => ['nullable', 'email', 'max:255'],
            'model' => ['required', 'string', 'max:100', 'regex:/^[\w.:-]+$/'],
            'reasoning_effort' => ['required', Rule::in(array_keys(self::EFFORTS))],
            'requests_per_minute' => ['required', 'integer', 'between:1,1000'],
            'operations_per_day' => ['required', 'integer', 'between:1,100000'],
            'pesos_per_dollar' => ['required', 'numeric', 'between:1,1000'],
            'prices' => ['array', 'max:30'],
            'prices.*.model' => ['required', 'string', 'max:100', 'regex:/^[\w.:-]+$/', 'distinct'],
            'prices.*.input' => $price,
            'prices.*.cached' => $price,
            'prices.*.output' => $price,
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'tagline' => 'lema', 'alert_email' => 'correo para avisos', 'model' => 'modelo', 'reasoning_effort' => 'esfuerzo de razonamiento',
            'requests_per_minute' => 'peticiones por minuto', 'operations_per_day' => 'operaciones por día', 'pesos_per_dollar' => 'tipo de cambio',
            'prices.*.model' => 'modelo', 'prices.*.input' => 'precio de entrada', 'prices.*.cached' => 'precio de entrada en caché', 'prices.*.output' => 'precio de salida',
        ];
    }

    /** @return array<string, mixed> By configuration key */
    public function settings(): array
    {
        return [
            'app.name' => $this->validated('name'),
            'app.tagline' => (string) $this->validated('tagline'),
            'app.alert_email' => $this->validated('alert_email'),
            'ai.model' => $this->validated('model'),
            'ai.reasoning_effort' => $this->validated('reasoning_effort'),
            'ai.limits.requests_per_minute' => (int) $this->validated('requests_per_minute'),
            'ai.limits.operations_per_day' => (int) $this->validated('operations_per_day'),
            'ai.pesos_per_dollar' => (float) $this->validated('pesos_per_dollar'),
            'ai.prices' => collect($this->validated('prices'))->mapWithKeys(fn ($row) => [$row['model'] => [
                'input' => (float) $row['input'], 'cached' => (float) $row['cached'], 'output' => (float) $row['output'],
            ]])->all(),
        ];
    }
}
