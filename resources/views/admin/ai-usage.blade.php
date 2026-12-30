@extends('layouts.app')
@section('title', 'Uso de la IA de todos')

@section('content')
    <header class="page-header">
        <h1>Uso de la IA de todos</h1>
        <a class="btn btn-secondary" href="{{ route('admin.ai-usage', ['mes' => $month, ...$onlyErrors ? [] : ['errores' => 1]]) }}">{{ $onlyErrors ? 'Ver todas' : 'Ver solo errores' }}</a>
    </header>
    @include('usage.month')
    @if ($totals->operations > 0)
        <div class="row g-4 mb-4">
            @foreach ($groups as $heading => $rows)
                <div class="col-lg-6">
                    <div class="panel h-100 overflow-x-auto">
                        <h2>Por {{ mb_strtolower($heading) }}</h2>
                        <div class="table-responsive"><table class="table data-table">
                            <thead><tr><th scope="col">{{ $heading }}</th><th scope="col">Peticiones</th><th scope="col">Tokens</th><th scope="col">Costo</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="primary-cell">{{ $row->label }}</td>
                                        <td data-label="Peticiones">{{ number_format($row->operations) }}</td>
                                        <td data-label="Tokens">{{ number_format($row->input + $row->output) }}</td>
                                        <td data-label="Costo">{{ App\Services\AI\CostEstimator::format((float) $row->cost) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @include('usage.documents')
    @include('usage.requests', ['heading' => $onlyErrors ? 'Peticiones con error' : 'Peticiones', 'people' => true])
@endsection
