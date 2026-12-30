<?php

namespace App\Enums;

enum SectionType: string
{
    case CentralPhrase = 'central_phrase';
    case Introduction = 'introduction';
    case Summary = 'summary';
    case PhilosophicalAnalysis = 'philosophical_analysis';
    case Comparison = 'comparison';
    case Synthesis = 'synthesis';
    case Conclusions = 'conclusions';
    case References = 'references';
    case Glossary = 'glossary';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::CentralPhrase => 'Frase central',
            self::Introduction => 'Introducción',
            self::Summary => 'Resumen filosófico',
            self::PhilosophicalAnalysis => 'Análisis filosófico',
            self::Comparison => 'Comparación de perspectivas',
            self::Synthesis => 'Síntesis',
            self::Conclusions => 'Conclusiones',
            self::References => 'Referencias',
            self::Glossary => 'Glosario',
            self::Custom => 'Sección libre',
        };
    }
}
