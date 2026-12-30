@props(['name', 'label', 'value' => null, 'help' => null])
@php
    $error = $errors->first($name);
    $describedBy = trim(($help ? "$name-help " : '').($error ? "$name-error" : ''));
@endphp
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <textarea name="{{ $name }}" id="{{ $name }}" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif {{ $attributes->class(['form-control', 'is-invalid' => $error]) }}>{{ old($name, $value) }}</textarea>
    @if ($help)<div class="form-text" id="{{ $name }}-help">{{ $help }}</div>@endif
    @if ($error)<div class="invalid-feedback" id="{{ $name }}-error">{{ $error }}</div>@endif
</div>
