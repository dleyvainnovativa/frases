<div class="panel mb-4">
    <form class="filter-row" method="GET">
        <div>
            <label class="form-label" for="mes">Mes</label>
            <select class="form-select" name="mes" id="mes">
                @for ($date = now()->startOfMonth(), $count = 0; $count < 13; $count++)
                    @php $value = $date->copy()->subMonths($count); @endphp
                    <option value="{{ $value->format('Y-m') }}" @selected($month === $value->format('Y-m'))>{{ ucfirst($value->translatedFormat('F Y')) }}</option>
                @endfor
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Ver</button>
    </form>
    <dl class="totals">
        <div><dt>Costo de OpenAI</dt><dd>{{ App\Services\AI\CostEstimator::format((float) $totals->cost) }}</dd></div>
        <div><dt>Peticiones</dt><dd>{{ number_format($totals->operations) }}</dd></div>
        <div><dt>Con error</dt><dd>{{ number_format($totals->failed) }}</dd></div>
        <div><dt>Tokens de entrada</dt><dd>{{ number_format($totals->input) }}</dd></div>
        <div><dt>Tokens de salida</dt><dd>{{ number_format($totals->output) }}</dd></div>
    </dl>
    <p class="text-secondary mt-3 mb-0">OpenAI cobra en dólares. Los costos se muestran en pesos, a ${{ number_format(config('ai.pesos_per_dollar'), 2) }} por dólar.</p>
</div>
