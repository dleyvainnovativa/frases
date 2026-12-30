@props(['operation', 'icon', 'tone' => null])
<button {{ $attributes->class('ai-action') }} type="button" data-operation="{{ $operation }}" @if ($tone) data-tone="{{ $tone }}" @endif>
    <x-icon :name="$icon" /><span class="ai-action-name">{{ $slot }}</span><span class="ai-price"></span>
</button>
