<?php

namespace App\Http\Requests;

use App\Enums\AnalysisMode;
use App\Enums\TemplateKind;
use App\Models\Document;
use App\Services\Documents\DocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document ? $this->user()->can('update', $document) : $this->user()->can('create', Document::class);
    }

    /** Phrase rows left completely blank are ignored. */
    protected function prepareForValidation(): void
    {
        $phrases = collect($this->input('phrases'))->filter(fn ($phrase) => is_array($phrase) && array_filter($phrase));

        $this->merge(['phrases' => $phrases->values()->all()]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'analysis_mode' => ['required', Rule::enum(AnalysisMode::class)],
            'template' => ['sometimes', Rule::exists('document_templates', 'slug')->where('kind', TemplateKind::Content->value)->where('enabled', true)],
            'phrases' => ['required', 'array', 'max:'.DocumentService::MAX_PHRASES],
            'phrases.*.text' => ['required', 'string', 'max:3000'],
            'phrases.*.author' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'phrases.required' => 'Escriba al menos una frase.',
            'phrases.*.text.required' => 'Escriba la frase o deje vacío también el autor.',
        ];
    }

    public function attributes(): array
    {
        return ['phrases.*.text' => 'frase', 'phrases.*.author' => 'autor', 'analysis_mode' => 'tipo de análisis', 'template' => 'tipo de documento'];
    }
}
