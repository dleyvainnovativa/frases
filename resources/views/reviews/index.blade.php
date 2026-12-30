@extends('layouts.app')
@section('title', 'Por revisar')

@section('content')
    <header class="page-header"><h1>Por revisar</h1></header>
    <div class="panel overflow-x-auto">
        @if ($reviews->isEmpty())
            <p class="empty">No hay documentos por revisar.</p>
        @else
            <table class="table data-table">
                <thead><tr><th scope="col">Título</th><th scope="col">Autor</th><th scope="col">Enviado</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($reviews as $review)
                        <tr>
                            <td class="primary-cell">{{ $review->version->snapshot['title'] }}</td>
                            <td data-label="Autor">{{ $review->user->name }}</td>
                            <td data-label="Enviado">{{ $review->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-lg-end"><a class="btn btn-secondary" href="{{ route('reviews.show', $review) }}" aria-label="Revisar {{ $review->version->snapshot['title'] }}"><x-icon name="eye" /> Revisar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $reviews->links() }}
        @endif
    </div>
@endsection
