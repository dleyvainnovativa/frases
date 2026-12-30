@props(['name', 'label', 'value'])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
@endphp
<label class="form-label" for="{{ $id }}">{{ $label }}</label>
<input @class(['form-control', 'is-invalid' => $errors->has($key)]) type="number" min="0" max="10000" name="{{ $name }}" id="{{ $id }}" value="{{ old($key, $value) }}" required>
