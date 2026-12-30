@if ($documents->isNotEmpty())
    <div class="panel mb-4 overflow-x-auto">
        <h2>Por documento</h2>
        <div class="table-responsive"><table class="table data-table">
            <thead><tr><th scope="col">Documento</th><th scope="col">Peticiones del mes</th><th scope="col">Costo del mes</th><th scope="col">Costo desde que se creó</th></tr></thead>
            <tbody>
                @foreach ($documents as $row)
                    <tr>
                        <td class="primary-cell">{{ $row->label }}</td>
                        <td data-label="Peticiones del mes">{{ number_format($row->operations) }}</td>
                        <td data-label="Costo del mes">{{ App\Services\AI\CostEstimator::format((float) $row->cost) }}</td>
                        <td data-label="Costo desde que se creó">{{ App\Services\AI\CostEstimator::format((float) $row->all_time) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
@endif
