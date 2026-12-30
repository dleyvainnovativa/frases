<?php

namespace App\Enums;

enum AiOperation: string
{
    case Outline = 'outline';
    case Generate = 'generate';
    case Expand = 'expand';
    case Summarize = 'summarize';
    case Improve = 'improve';
    case Arguments = 'arguments';
    case References = 'references';
    case Tone = 'tone';
    case Question = 'question';
    case Review = 'review';
    case SelectionRewrite = 'selection_rewrite';
    case SelectionExpand = 'selection_expand';
    case SelectionSummarize = 'selection_summarize';
    case SelectionCorrect = 'selection_correct';
    case SelectionClarify = 'selection_clarify';
    case SelectionTone = 'selection_tone';
    case SelectionExplain = 'selection_explain';

    public function label(): string
    {
        return match ($this) {
            self::Outline => 'Plan del estudio',
            self::Generate => 'Redacción de la sección',
            self::Expand => 'Ampliación',
            self::Summarize => 'Resumen',
            self::Improve => 'Mejor redacción',
            self::Arguments => 'Más argumentos',
            self::References => 'Referencias sugeridas',
            self::Tone => 'Cambio de tono',
            self::Question => 'Respuesta a su pregunta',
            self::Review => 'Revisión de coherencia',
            self::SelectionRewrite => 'Texto reescrito',
            self::SelectionExpand => 'Texto ampliado',
            self::SelectionSummarize => 'Texto resumido',
            self::SelectionCorrect => 'Ortografía y gramática',
            self::SelectionClarify => 'Texto más claro',
            self::SelectionTone => 'Texto con otro tono',
            self::SelectionExplain => 'Explicación',
        };
    }

    public function usesSelection(): bool
    {
        return str_starts_with($this->value, 'selection_');
    }

    public function needsTone(): bool
    {
        return $this === self::Tone || $this === self::SelectionTone;
    }

    /** What the person can do with the result. */
    public function suggestionKind(): SuggestionKind
    {
        return match (true) {
            in_array($this, [self::Question, self::Review, self::SelectionExplain], true) => SuggestionKind::Answer,
            $this->usesSelection() => SuggestionKind::Selection,
            in_array($this, [self::Expand, self::Arguments, self::References], true) => SuggestionKind::Append,
            default => SuggestionKind::Replace,
        };
    }

    /** Operations a person can ask for one by one. */
    public static function requestable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $case) => $case !== self::Outline));
    }
}
