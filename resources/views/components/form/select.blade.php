@props(['name', 'label', 'options', 'value' => null, 'help' => null, 'hideLabel' => false])
@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['-', ''], $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($key);
    $selected = (string) old($key, $value);
    $describedBy = trim(($help ? "$id-help " : '').($error ? "$id-error" : ''));
@endphp
<div>
    <label @class(['form-label', 'visually-hidden' => $hideLabel]) for="{{ $id }}">{{ $label }}</label>
    <select name="{{ $name }}" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['id' => $id])->class(['form-select', 'is-invalid' => $error]) }}>
        @foreach ($options as $option => $text)
            <option value="{{ $option }}" @selected($selected === (string) $option)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($help)<div class="form-text" id="{{ $id }}-help">{{ $help }}</div>@endif
    @if ($error)<div class="invalid-feedback" id="{{ $id }}-error">{{ $error }}</div>@endif
</div>
