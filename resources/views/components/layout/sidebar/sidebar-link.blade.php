@props([
    'access' => null,
])

@php
    $showLink = true;

    if ($access && Auth::check()) {
        // This only hides navigation; route middleware/policies remain the authorization boundary.
        $column = "access {$access}";
        $showLink = (bool) Auth::user()->hasPermissionTo($column) ?? false;
    }
@endphp

@if ($showLink)
    <a {{
        $attributes->merge([
            'class' => 'flex items-center gap-3 px-4 py-2 text-sm text-base-content/80 hover:bg-primary/8 hover:text-base-content transition-colors border-l-2 border-transparent hover:border-primary',
        ])
    }}>
        @if ($icon ?? false)
            <span class="shrink-0">{{ $icon }}</span>
        @endif

        <span>{{ $slot }}</span>
    </a>
@endif
