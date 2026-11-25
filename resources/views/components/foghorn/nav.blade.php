{{-- Tabs across the top of the Foghorn pages. --}}
<div role="tablist" class="tabs tabs-box tabs-sm mb-3 w-fit">
    @foreach ([
        'alerts.create' => 'Send',
        'alerts.index' => 'History',
        'locks.index' => 'Screen locks',
        'schedules.index' => 'Schedules',
    ] as $route => $label)
        @if ($route !== 'schedules.index' || auth()->user()->can('alerts:schedule'))
            <a role="tab" href="{{ route($route) }}" class="tab {{ request()->routeIs($route) ? 'tab-active' : '' }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
