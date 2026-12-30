<?php

namespace App\Http\Controllers;

use App\Enums\AiOperation;
use App\Enums\AnalysisDepth;
use App\Services\AI\CostEstimator;
use App\Services\AI\UsageReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** What the person's own use of the assistant costs, and what to expect of each action. */
class UsageController extends Controller
{
    public function __invoke(Request $request, CostEstimator $estimator): View
    {
        $report = new UsageReport($request->string('mes'), $request->user());
        $price = fn (AiOperation $operation) => $estimator->operation($operation, AnalysisDepth::Standard, CostEstimator::TYPICAL);

        return view('usage.index', [
            'month' => $report->month,
            'totals' => $report->totals(),
            'documents' => $report->documents(),
            'generations' => $report->query()->with('document')->latest('id')->paginate(30)->withQueryString(),
            'examples' => [
                'Corregir o reescribir un párrafo' => $price(AiOperation::SelectionCorrect),
                'Hacer una pregunta' => $price(AiOperation::Question),
                'Resumir una sección' => $price(AiOperation::Summarize),
                'Mejorar la redacción o cambiar el tono de una sección' => $price(AiOperation::Improve),
                'Ampliar una sección' => $price(AiOperation::Expand),
                'Escribir una sección' => $price(AiOperation::Generate),
                'Revisar la coherencia del documento' => $price(AiOperation::Review),
                ...collect(AnalysisDepth::cases())->mapWithKeys(fn (AnalysisDepth $depth) => [
                    'Escribir un estudio con 3 perspectivas, profundidad '.mb_strtolower($depth->label()) => $estimator->study(3, $depth, 200),
                ])->all(),
            ],
        ]);
    }
}
