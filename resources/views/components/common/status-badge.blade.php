@props(['type', 'text'])

{{-- Reject unsupported variants instead of rendering a badge with no matching status color. --}}
@php
    $badgeClass = match ($type) {
        'warning' => 'badge-warning',
        'success' => 'badge-success',
        'error' => 'badge-error',
        default => throw new \InvalidArgumentException("Unsupported status badge type [{$type}]."),
    };
@endphp

<span {{ $attributes->merge(['class' => "badge badge-sm gap-1 {$badgeClass}"]) }}>
    @if ($type === 'warning')
        <x-heroicon-o-exclamation-triangle class="h-3 w-3" aria-hidden="true" />
    @elseif ($type === 'success')
        <x-heroicon-o-check class="h-3 w-3" aria-hidden="true" />
    @else
        <x-heroicon-o-x-mark class="h-3 w-3" aria-hidden="true" />
    @endif
    {{ $text }}
</span>
