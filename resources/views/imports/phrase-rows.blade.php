{{-- Phrases to write one by one. app.js adds and removes the rows. --}}
<div data-phrases data-min="{{ $min }}">
    @for ($index = 0; $index < $min; $index++)
        @include('documents.phrase-fields', ['phrase' => []])
    @endfor
</div>
<button class="btn btn-secondary" type="button" data-add-phrase><x-icon name="plus" /> Añadir otra frase</button>
<template data-phrase-template>@include('documents.phrase-fields', ['index' => '__INDEX__', 'phrase' => []])</template>
