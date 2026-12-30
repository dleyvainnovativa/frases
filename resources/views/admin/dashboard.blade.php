@extends('layouts.app')
@section('title', 'Panel de control')

@section('content')
    <header class="page-header"><h1>Panel de control</h1></header>
    <div class="panel mb-4">
        <h2>Contenido</h2>
        <dl class="totals">
            <div><dt>Personas con acceso</dt><dd><a href="{{ route('admin.users.index') }}">{{ number_format($users) }}</a></dd></div>
            <div><dt>Documentos</dt><dd><a href="{{ route('admin.documents') }}">{{ number_format($documents) }}</a></dd></div>
            <div><dt>Artículos publicados</dt><dd><a href="{{ route('admin.publications') }}">{{ number_format($published) }}</a></dd></div>
            <div><dt>Por revisar</dt><dd><a href="{{ route('reviews.index') }}">{{ number_format($pending) }}</a></dd></div>
        </dl>
    </div>
    <div class="panel mb-4">
        <h2>Inteligencia artificial este mes</h2>
        <dl class="totals">
            <div><dt>Operaciones</dt><dd><a href="{{ route('admin.ai-usage') }}">{{ number_format($ai->operations) }}</a></dd></div>
            <div><dt>Con error</dt><dd><a href="{{ route('admin.ai-usage', ['errores' => 1]) }}">{{ number_format($ai->failed) }}</a></dd></div>
            <div><dt>Costo de OpenAI</dt><dd>{{ App\Services\AI\CostEstimator::format((float) $ai->cost) }}</dd></div>
            <div><dt>Tokens</dt><dd>{{ number_format($ai->tokens) }}</dd></div>
        </dl>
    </div>
    <div class="panel">
        <h2>Estado del sistema</h2>
        @include('admin.health')
        <a class="btn btn-secondary mt-3" href="{{ route('admin.system') }}">Ver errores y respaldos</a>
    </div>
@endsection
