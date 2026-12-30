<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GenerationStatus;
use App\Http\Controllers\Controller;
use App\Services\AI\UsageReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AiUsageController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('administer');
        $report = new UsageReport($request->string('mes'));
        $onlyErrors = $request->boolean('errores');

        return view('admin.ai-usage', [
            'onlyErrors' => $onlyErrors,
            'month' => $report->month,
            'totals' => $report->totals(),
            'groups' => ['Persona' => $report->people(), 'Modelo' => $report->models()],
            'documents' => $report->documents(),
            'generations' => $report->query()->with('user', 'document')
                ->when($onlyErrors, fn ($query) => $query->where('status', GenerationStatus::Failed))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }
}
