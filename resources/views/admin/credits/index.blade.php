@extends('layouts.app')
@section('title', 'Créditos')

@section('content')
    <header class="page-header"><h1>Créditos</h1></header>
    <form class="panel mb-4" method="POST" action="{{ route('admin.credits.store') }}">
        @csrf
        <input type="hidden" name="key" value="{{ str()->uuid() }}">
        <h2>Asignar créditos</h2>
        <div class="row g-3 align-items-start">
            <div class="col-lg-4">
                <label class="form-label" for="user">Persona</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('user')]) name="user" id="user" required>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('user') == $user->id)>{{ $user->name }} ({{ number_format($user->availableCredits()) }} disponibles)</option>
                    @endforeach
                </select>
                @error('user')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-lg-3"><x-form.input name="amount" label="Cantidad" type="number" step="1" required help="Use un número negativo para quitar." /></div>
            <div class="col-lg-3"><x-form.input name="note" label="Nota (opcional)" maxlength="255" /></div>
            <div class="col-lg-auto">
                <span class="form-label d-none d-lg-block" aria-hidden="true">&nbsp;</span>
                <button class="btn btn-primary" type="submit"><x-icon name="check" /> Asignar</button>
            </div>
        </div>
    </form>
    <div class="panel overflow-x-auto">
        <h2>Movimientos</h2>
        <form class="filter-row" method="GET">
            <x-form.select name="persona" label="Mostrar" :options="['' => 'Todas las personas'] + $users->pluck('name', 'id')->all()" :value="$person ?: ''" />
            <button class="btn btn-secondary" type="submit">Ver</button>
        </form>
        @if ($transactions->isEmpty())
            <p class="empty">Todavía no hay movimientos.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Persona</th><th scope="col">Fecha</th><th scope="col">Movimiento</th><th scope="col">Créditos</th><th scope="col">Saldo</th><th scope="col">Detalle</th></tr></thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td class="primary-cell">{{ $transaction->user->name }}</td>
                            <td data-label="Fecha">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Movimiento">{{ $transaction->type->label() }}</td>
                            <td data-label="Créditos">{{ $transaction->signedAmount() }}</td>
                            <td data-label="Saldo">{{ number_format($transaction->balance_after) }}</td>
                            <td data-label="Detalle">{{ $transaction->generation?->operation->label() ?? implode('. ', array_filter([$transaction->note, $transaction->creator ? 'Por '.$transaction->creator->name : null])) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $transactions->links() }}
        @endif
    </div>
@endsection
