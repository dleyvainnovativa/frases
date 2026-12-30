@props(['command', 'label', 'colors', 'none'])
<div class="dropdown">
    <button class="tool tool-color" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ $label }}" title="{{ $label }}">{{ $slot }}</button>
    <ul class="dropdown-menu">
        <li><button class="dropdown-item" type="button" data-command="{{ $command }}" data-value="">{{ $none }}</button></li>
        @foreach ($colors as $name => $color)
            <li><button class="dropdown-item swatch-item" type="button" data-command="{{ $command }}" data-value="{{ $color }}"><span class="swatch" style="background:{{ $color }}"></span>{{ $name }}</button></li>
        @endforeach
    </ul>
</div>
