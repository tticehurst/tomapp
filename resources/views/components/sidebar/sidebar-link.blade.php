@props([
    'access' => 8, // default = guest
])

@php
    $user = Auth::user();
    $userLevel = $user->access_level ?? 8; // guest fallback
@endphp

@if ($userLevel <= $access)
    <a
        {{ $attributes->merge([
            'class' =>
                'flex items-center gap-3 px-4 py-2 text-sm text-base-content/80 hover:bg-primary/8 hover:text-base-content transition-colors border-l-2 border-transparent hover:border-primary',
        ]) }}>

        @if ($icon ?? false)
            <span class="h-4 w-4 shrink-0">{{ $icon }}</span>
        @endif

        <span>{{ $slot }}</span>
    </a>
@endif
