<x-layout.layout>
    <x-card class="max-w-4xl justify-self-center-safe">
        <x-slot name="header">
            <div class="flex items-center justify-between w-full gap-4">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold font-mono truncate flex items-center gap-2">
                        {{ $computer }}
                        @if ($status && ($status['online'] ?? false))
                            <span class="badge badge-success badge-sm font-sans">On</span>
                        @elseif ($statusKnown)
                            <span class="badge badge-ghost badge-sm font-sans">{{ $status ? 'Off' : 'No Foghorn client' }}</span>
                        @endif
                    </h1>
                    <p class="text-sm font-normal text-base-content/60">in {{ $room->room_name }}</p>
                </div>
                <a href="{{ route('rooms.show', $room) }}" class="btn btn-ghost btn-sm">Back to {{ $room->room_name }}</a>
            </div>
        </x-slot>

        @if (!$foghornReady)
            <p class="text-sm text-base-content/60">Connect Foghorn to see whether this computer is on and who is using it.</p>
        @elseif (!$statusKnown)
            <div role="alert" class="alert alert-soft text-sm">
                Foghorn could not say what this computer is doing. Its API token may be missing the read scope.
            </div>
        @elseif (!$status)
            <div role="alert" class="alert alert-soft text-sm" data-pest="no-client">
                This computer has never connected to Foghorn, so alerts will not reach it. Install the Foghorn client on it
                and point it at your Foghorn server.
            </div>
        @else
            <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-1 text-sm" data-pest="computer-status">
                <dt class="text-base-content/60">Signed in</dt>
                <dd>{{ ($status['online'] ?? false) && filled($status['user'] ?? null) ? $status['user'] : '—' }}</dd>
                <dt class="text-base-content/60">Last seen</dt>
                <dd>
                    @if (filled($status['last_seen'] ?? null))
                        {{ \Illuminate\Support\Carbon::parse($status['last_seen'])->timezone(config('app.timezone'))->diffForHumans() }}
                    @else
                        —
                    @endif
                </dd>
                <dt class="text-base-content/60">IP address</dt>
                <dd class="font-mono">{{ $status['ip'] ?? '—' }}</dd>
                <dt class="text-base-content/60">Windows</dt>
                <dd>{{ $status['os'] ?? '—' }}</dd>
                <dt class="text-base-content/60">Foghorn client</dt>
                <dd>{{ $status['version'] ?? '—' }}</dd>
                @if (filled($status['domain'] ?? null))
                    <dt class="text-base-content/60">Domain</dt>
                    <dd>{{ $status['domain'] }}</dd>
                @endif
            </dl>
        @endif
    </x-card>

    @if ($canControl && $foghornReady)
        <x-card class="max-w-4xl justify-self-center-safe mt-2" data-pest="computer-foghorn">
            <x-slot name="header">Alert or lock just this computer</x-slot>

            <x-foghorn.active-locks :locks="$activeLocks" />

            <form method="POST" action="{{ route('rooms.computer.alert', [$room, $computer]) }}" class="flex flex-col gap-3"
                data-pest="computer-alert-form">
                @csrf
                <x-foghorn.alert-fields :options="$formOptions" />
                <div>
                    <button type="submit" class="btn btn-primary btn-sm">Send to {{ $computer }}</button>
                </div>
            </form>

            @if ($canLock)
                <div class="divider m-0"></div>
                <form method="POST" action="{{ route('rooms.computer.lock', [$room, $computer]) }}" class="flex flex-col gap-2"
                    data-pest="computer-lock-form">
                    @csrf
                    <x-foghorn.lock-fields />
                    <div>
                        <button type="submit" class="btn btn-secondary btn-sm">Lock {{ $computer }}</button>
                    </div>
                </form>
            @endif
        </x-card>
    @endif

    @if ($recent->isNotEmpty())
        <x-card class="max-w-4xl justify-self-center-safe mt-2">
            <x-slot name="header">Recent alerts and locks here</x-slot>
            <ul class="flex flex-col text-sm">
                @foreach ($recent as $action)
                    <li class="flex justify-between gap-3 py-1 border-b border-base-content/5">
                        <span>
                            <span class="badge badge-xs {{ $action->kind === 'lock' ? 'badge-warning' : 'badge-info' }}">{{ $action->kind }}</span>
                            @if ($action->kind === 'alert')
                                <a class="link" href="{{ route('alerts.show', $action) }}">{{ $action->title }}</a>
                            @else
                                {{ $action->title ?? 'Screens locked' }}
                            @endif
                            <span class="text-base-content/50">to {{ $action->target_label }}</span>
                        </span>
                        <span class="text-base-content/50 whitespace-nowrap">{{ $action->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif
</x-layout.layout>
