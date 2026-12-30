<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Services\System\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('administer');

        return view('admin.settings', [
            'prices' => collect(config('ai.prices'))->map(fn ($price, $model) => ['model' => $model, ...$price])->values()
                // Two empty rows, for new models.
                ->concat(array_fill(0, 2, ['model' => '', 'input' => '', 'cached' => '', 'output' => '']))->all(),
            'efforts' => SettingsRequest::EFFORTS,
        ]);
    }

    public function update(SettingsRequest $request, SettingsService $settings): RedirectResponse
    {
        $settings->save($request->settings());

        return redirect()->route('admin.settings.edit')->with('status', 'La configuración se guardó.');
    }
}
