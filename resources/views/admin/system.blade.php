@extends('layouts.app')
@section('title', 'Sistema')

@section('content')
    <header class="page-header"><h1>Sistema</h1></header>
    <div class="panel mb-4">
        <h2>Estado</h2>
        @include('admin.health')
    </div>
    <div class="panel mb-4">
        <div class="panel-heading">
            <h2>Respaldos</h2>
            <form method="POST" action="{{ route('admin.system.backups.store') }}">
                @csrf
                <button class="btn btn-secondary" type="submit"><x-icon name="archive" /> Crear un respaldo ahora</button>
            </form>
        </div>
        <p>Se crea uno cada día y se conservan los últimos {{ config('backup.keep') }}. Descargue uno de vez en cuando: si el servidor falla, estos se pierden con él.</p>
        @if ($backups === [])
            <p class="empty">Todavía no hay respaldos.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Fecha</th><th scope="col">Tamaño</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($backups as $backup)
                        <tr>
                            <td class="primary-cell">{{ $backup['date']->format('d/m/Y H:i') }}</td>
                            <td data-label="Tamaño">{{ number_format($backup['size'] / 1048576, 1) }} MB</td>
                            <td class="text-lg-end"><a class="btn btn-secondary" href="{{ route('admin.system.backups.download', $backup['name']) }}" aria-label="Descargar el respaldo del {{ $backup['date']->format('d/m/Y H:i') }}"><x-icon name="arrow-down" /> Descargar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="panel mb-4">
        <h2>Trabajos con error</h2>
        @if ($jobs->isEmpty())
            <p class="empty">No hay trabajos con error.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Trabajo</th><th scope="col">Fecha</th><th scope="col">Motivo</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($jobs as $job)
                        <tr>
                            <td class="primary-cell">{{ $job->name }}</td>
                            <td data-label="Fecha">{{ $job->date->format('d/m/Y H:i') }}</td>
                            <td data-label="Motivo" class="text-break">{{ $job->reason }}</td>
                            <td>
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('admin.system.jobs.retry', $job->uuid) }}">@csrf<button class="btn btn-secondary" type="submit"><x-icon name="refresh" /> Reintentar</button></form>
                                    <form method="POST" action="{{ route('admin.system.jobs.forget', $job->uuid) }}">@csrf @method('DELETE')<button class="btn btn-secondary" type="submit"><x-icon name="trash" /> Quitar</button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="panel">
        <div class="panel-heading">
            <h2>Errores de la aplicación</h2>
            @if ($errors_seen->isNotEmpty())
                <form method="POST" action="{{ route('admin.system.errors.clear') }}">@csrf @method('DELETE')<button class="btn btn-secondary" type="submit"><x-icon name="trash" /> Vaciar la lista</button></form>
            @endif
        </div>
        @if ($errors_seen->isEmpty())
            <p class="empty">No hay errores.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Error</th><th scope="col">Última vez</th><th scope="col">Veces</th></tr></thead>
                <tbody>
                    @foreach ($errors_seen as $error)
                        <tr>
                            <td class="primary-cell text-break">{{ $error->message }}<span class="d-block fw-normal text-secondary">{{ $error->place }}@if ($error->path), en /{{ ltrim($error->path, '/') }}@endif</span></td>
                            <td data-label="Última vez">{{ $error->last_seen_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Veces">{{ number_format($error->times) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
