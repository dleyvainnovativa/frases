@props(['document'])
@if (auth()->user()->can('update', $document))
    <a class="text-link back-link" href="{{ route('documents.edit', $document) }}"><x-icon name="back" /> Seguir editando</a>
@elseif ($document->user_id !== auth()->id() && $document->isInReview())
    <a class="text-link back-link" href="{{ route('reviews.index') }}"><x-icon name="back" /> Por revisar</a>
@else
    <a class="text-link back-link" href="{{ route('documents.index') }}"><x-icon name="back" /> Mis documentos</a>
@endif
