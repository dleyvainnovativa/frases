@extends('layouts.app')
@section('title', 'Mis créditos')

@section('content')
    <header class="page-header"><h1>Mis créditos</h1></header>
    <div class="panel mb-4">
        <p class="h2 mb-1">{{ number_format($user->availableCredits()) }} disponibles</p>
        @if ($user->credit_reserved)<p>{{ number_format($user->credit_reserved) }} apartados para trabajos en curso.</p>@endif
        <p class="mb-0">Escribir y editar no gasta créditos. Solo los usa el asistente de IA, y si algo falla se le devuelven.</p>
    </div>
    <div class="panel overflow-x-auto">
        <h2>Movimientos</h2>
        @if ($transactions->isEmpty())
            <p class="empty">Todavía no hay movimientos.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Movimiento</th><th scope="col">Fecha</th><th scope="col">Créditos</th><th scope="col">Detalle</th></tr></thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td class="primary-cell">{{ $transaction->type->label() }}</td>
                            <td data-label="Fecha">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Créditos">{{ $transaction->signedAmount() }}</td>
                            <td data-label="Detalle">{{ $transaction->generation ? $transaction->generation->operation->label().($transaction->generation->document ? ' en «'.$transaction->generation->document->title.'»' : '') : $transaction->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $transactions->links() }}
        @endif
    </div>
@endsection
