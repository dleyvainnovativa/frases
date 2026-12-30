<?php

namespace App\Http\Requests;

use App\Enums\AnalysisDepth;
use App\Enums\SectionType;
use App\Enums\TemplateKind;
use App\Enums\WritingTone;
use App\Models\DocumentTemplate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TemplateRequest extends FormRequest
{
    public const FONTS = ['Georgia', 'Times New Roman', 'Arial', 'Verdana'];

    public const PAGE_NUMBERS = ['bottom-center' => 'Abajo, al centro', 'bottom-right' => 'Abajo, a la derecha', 'top-right' => 'Arriba, a la derecha'];

    /** Stands for one section per chosen perspective. */
    private const PERSPECTIVES = 'Perspectivas';

    public function authorize(): bool
    {
        return $this->user()->can('administer');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'position' => ['required', 'integer', 'between:0,999'],
            'enabled' => ['required', 'boolean', $this->keepsOneEnabled(...)],
            ...$this->kind() === TemplateKind::Visual ? $this->visualRules() : $this->contentRules(),
        ];
    }

    private function visualRules(): array
    {
        return [
            'body_font' => ['required', Rule::in(self::FONTS)],
            'heading_font' => ['required', Rule::in(self::FONTS)],
            'size' => ['required', 'numeric', 'between:9,18'],
            'line_height' => ['required', 'numeric', 'between:1,2.5'],
            'align' => ['required', Rule::in(['left', 'justify'])],
            'text_color' => ['required', 'hex_color', 'size:7'],
            'heading_color' => ['required', 'hex_color', 'size:7'],
            'accent_color' => ['required', 'hex_color', 'size:7'],
            'margin' => ['required', 'numeric', 'between:15,45'],
            'header' => ['required', 'boolean'],
            'page_number' => ['required', Rule::in(array_keys(self::PAGE_NUMBERS))],
        ];
    }

    private function contentRules(): array
    {
        return [
            'sections' => ['required', 'string', 'max:3000', function (string $attribute, mixed $value, Closure $fail) {
                if (count(self::lines($value)) > 40) {
                    $fail('Escriba 40 secciones como máximo.');
                }
                if (collect(self::lines($value))->contains(fn ($line) => mb_strlen($line) > 200)) {
                    $fail('El nombre de cada sección puede tener hasta 200 caracteres.');
                }
            }],
            'perspectives' => ['array'],
            'perspectives.*' => ['string', Rule::exists('philosophical_perspectives', 'slug')],
            'depth' => ['required', Rule::enum(AnalysisDepth::class)],
            'tone' => ['required', Rule::enum(WritingTone::class)],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'style' => ['required', Rule::exists('document_templates', 'slug')->where('kind', TemplateKind::Visual->value)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'description' => 'descripción', 'position' => 'orden', 'enabled' => 'estado', 'body_font' => 'letra del texto', 'heading_font' => 'letra de los títulos',
            'size' => 'tamaño de letra', 'line_height' => 'espacio entre renglones', 'align' => 'alineación', 'text_color' => 'color del texto', 'heading_color' => 'color de los títulos',
            'accent_color' => 'color de los adornos', 'margin' => 'margen', 'header' => 'encabezado', 'page_number' => 'número de página', 'sections' => 'secciones',
            'perspectives' => 'perspectivas', 'depth' => 'profundidad', 'tone' => 'tono', 'instructions' => 'indicaciones para la IA', 'style' => 'estilo del PDF',
        ];
    }

    public function template(): array
    {
        $data = $this->safe();

        return [
            'name' => $data['name'], 'description' => $data['description'], 'position' => (int) $data['position'], 'enabled' => $this->boolean('enabled'),
            'config' => $this->kind() === TemplateKind::Visual ? [
                ...$data->only('body_font', 'heading_font', 'align', 'text_color', 'heading_color', 'accent_color', 'page_number'),
                'size' => (float) $data['size'], 'line_height' => (float) $data['line_height'], 'margin' => (float) $data['margin'], 'header' => $this->boolean('header'),
            ] : [
                ...$data->only('depth', 'tone', 'style'),
                'instructions' => $data['instructions'] ?? null,
                'perspectives' => array_values($data['perspectives'] ?? []),
                'sections' => array_map(self::entry(...), self::lines($data['sections'])),
            ],
        ];
    }

    /** The stored list, as the person reads and writes it. */
    public static function sectionLines(array $sections): string
    {
        return implode("\n", array_map(fn (string $entry) => match (true) {
            $entry === 'perspectives' => self::PERSPECTIVES,
            str_starts_with($entry, 'custom:') => substr($entry, 7),
            default => SectionType::from($entry)->label(),
        }, $sections));
    }

    private static function entry(string $line): string
    {
        $same = fn (string $label) => mb_strtolower($label) === mb_strtolower($line);
        // The central phrase opens every document, and a perspective's section needs its perspective.
        $type = collect(SectionType::cases())->reject(fn ($type) => in_array($type, [SectionType::Custom, SectionType::CentralPhrase, SectionType::PhilosophicalAnalysis], true))
            ->first(fn ($type) => $same($type->label()));

        return $same(self::PERSPECTIVES) ? 'perspectives' : ($type->value ?? "custom:$line");
    }

    /** @return array<string> */
    private static function lines(mixed $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) $text)), filled(...)));
    }

    private function kind(): TemplateKind
    {
        return $this->route('template')->kind ?? $this->route('kind');
    }

    /** New documents and PDFs always need at least one template of each kind. */
    private function keepsOneEnabled(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->boolean('enabled') && ! DocumentTemplate::available($this->kind())->whereKeyNot($this->route('template')?->id)->exists()) {
            $fail('Debe quedar al menos una plantilla activa de este tipo.');
        }
    }
}
