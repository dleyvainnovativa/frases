@extends('layouts.app')
@section('title', 'Configuración')

@section('content')
    <header class="page-header"><h1>Configuración</h1></header>
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">No se guardó nada. Revise lo que falta:
            <ul class="mb-0">@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="panel mb-4">
            <h2>Sitio</h2>
            <div class="form-narrow">
                <x-form.input name="name" label="Nombre de la aplicación" :value="config('app.name')" maxlength="60" required />
                <x-form.input name="tagline" label="Lema (opcional)" :value="config('app.tagline')" maxlength="120" />
                <x-form.input name="alert_email" label="Correo para avisos de errores (opcional)" type="email" :value="config('app.alert_email')" help="Recibe como máximo un correo al día por cada error distinto." />
            </div>
        </div>
        <div class="panel mb-4">
            <h2>Inteligencia artificial</h2>
            <p>La clave de OpenAI se guarda en el archivo .env del servidor y no se muestra aquí.</p>
            <div class="row g-3">
                <div class="col-lg-6"><x-form.input name="model" label="Modelo de OpenAI" :value="config('ai.model')" maxlength="100" required help="Escríbalo exactamente como lo nombra OpenAI." /></div>
                <div class="col-lg-6"><x-form.select name="reasoning_effort" label="Esfuerzo de razonamiento" :options="$efforts" :value="config('ai.reasoning_effort')" help="Un esfuerzo mayor tarda y cuesta más." /></div>
                <div class="col-lg-6"><x-form.input name="requests_per_minute" label="Peticiones por minuto y persona" type="number" min="1" max="1000" :value="config('ai.limits.requests_per_minute')" required /></div>
                <div class="col-lg-6"><x-form.input name="operations_per_day" label="Operaciones por día y persona" type="number" min="1" max="100000" :value="config('ai.limits.operations_per_day')" required /></div>
            </div>
        </div>
        <div class="panel mb-4">
            <h2>Costos de la IA</h2>
            <div class="form-narrow">
                <x-form.input name="pesos_per_dollar" label="Tipo de cambio: pesos por dólar" type="number" min="1" max="1000" step="any" :value="config('ai.pesos_per_dollar')" required help="OpenAI cobra en dólares. Con este valor, todos los costos se muestran en pesos. Actualícelo de vez en cuando." />
            </div>
            <h3 class="h5 mt-4">Precios de OpenAI</h3>
            <p>En dólares por millón de tokens, como los publica OpenAI. Para quitar un modelo, borre su nombre.</p>
            <table class="table data-table price-table">
                <thead><tr><th scope="col">Modelo</th><th scope="col">Entrada</th><th scope="col">Entrada en caché</th><th scope="col">Salida</th></tr></thead>
                <tbody>
                    @foreach (old('prices', $prices) as $index => $price)
                        <tr>
                            @foreach (['model' => 'Modelo', 'input' => 'Entrada', 'cached' => 'Entrada en caché', 'output' => 'Salida'] as $key => $label)
                                <td data-label="{{ $label }}"><input @class(['form-control', 'is-invalid' => $errors->has("prices.$index.$key")]) name="prices[{{ $index }}][{{ $key }}]" value="{{ $price[$key] ?? '' }}" aria-label="{{ $label }}, renglón {{ $loop->parent->iteration }}" @if ($key !== 'model') type="number" step="any" min="0" @else maxlength="100" @endif></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button class="btn btn-primary" type="submit"><x-icon name="check" /> Guardar la configuración</button>
    </form>
@endsection
