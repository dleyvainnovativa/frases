@extends('layouts.app')
@section('title', 'Uso de la IA')

@section('content')
    <header class="page-header"><h1>Uso de la IA</h1></header>
    @include('usage.month')
    <div class="panel mb-4">
        <h2>Cuánto cuesta cada acción</h2>
        <p>Escribir y editar no cuesta nada. Solo cuesta lo que se pide al asistente de IA. Son costos aproximados y antes de impuestos: cambian con la extensión del texto.</p>
        <div class="table-responsive"><table class="table data-table">
            <thead><tr><th scope="col">Acción</th><th scope="col">Costo aproximado</th></tr></thead>
            <tbody>
                @foreach ($examples as $action => $cost)
                    <tr><td class="primary-cell">{{ $action }}</td><td data-label="Costo aproximado">{{ App\Services\AI\CostEstimator::format($cost) }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
    @include('usage.documents')
    @include('usage.requests', ['heading' => 'Peticiones del mes', 'people' => false])
@endsection
