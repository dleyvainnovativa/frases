@props(['command', 'label', 'icon' => null, 'value' => null, 'text' => false])
<button {{ $attributes->class(['tool', 'tool-text' => $text]) }} type="button" data-command="{{ $command }}" @if ($value !== null) data-value="{{ $value }}" @endif @unless ($text) aria-label="{{ $label }}" title="{{ $label }}" @endunless>
    @if ($icon)<x-icon :name="$icon" />@else{{ $slot }}@endif
    @if ($text)<span>{{ $label }}</span>@endif
</button>
