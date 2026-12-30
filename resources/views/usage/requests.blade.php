<div class="panel overflow-x-auto">
    <h2>{{ $heading }}</h2>
    @if ($generations->isEmpty())
        <p class="empty">No hay peticiones.</p>
    @else
        <div class="table-responsive"><table class="table data-table">
            <thead>
                <tr>
                    <th scope="col">Acción</th><th scope="col">Fecha</th>
                    @if ($people)<th scope="col">Persona</th><th scope="col">Modelo</th>@endif
                    <th scope="col">Tokens de entrada</th><th scope="col">Tokens de salida</th><th scope="col">Costo</th><th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($generations as $generation)
                    <tr>
                        <td class="primary-cell">{{ $generation->operation->label() }}<span class="d-block fw-normal text-secondary">{{ $generation->document?->title }}</span></td>
                        <td data-label="Fecha">{{ $generation->created_at->format('d/m/Y H:i') }}</td>
                        @if ($people)
                            <td data-label="Persona">{{ $generation->user->name }}</td>
                            <td data-label="Modelo">{{ $generation->model ?? 'Sin enviar' }}</td>
                        @endif
                        <td data-label="Tokens de entrada">{{ number_format($generation->input_tokens) }}</td>
                        <td data-label="Tokens de salida">{{ number_format($generation->output_tokens) }}@if ($generation->reasoning_tokens)<span class="d-block text-secondary">{{ number_format($generation->reasoning_tokens) }} de razonamiento</span>@endif</td>
                        <td data-label="Costo">{{ $generation->api_cost === null ? ($generation->output_tokens ? 'Sin precio' : '') : App\Services\AI\CostEstimator::format((float) $generation->api_cost) }}</td>
                        <td data-label="Estado">{{ $generation->status->label() }}@if ($people && $generation->error_code)<span class="d-block text-secondary">{{ $generation->error_code }}</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $generations->links() }}
    @endif
</div>
