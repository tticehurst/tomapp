<x-layout.layout>
    <x-card class="max-w-4xl justify-self-center-safe">
        <x-slot name="header">
            <div class="flex items-center justify-between w-full gap-4">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold truncate">{{ $room->room_name }}</h1>
                    @if (filled($room->room_description))
                        <p class="text-sm font-normal text-base-content/60">{{ $room->room_description }}</p>
                    @endif
                </div>
                <a href="{{ route('welcome') }}" class="btn btn-ghost btn-sm">Back to my rooms</a>
            </div>
        </x-slot>

        @unless ($room->room_active)
            <div role="alert" class="alert alert-warning alert-soft text-sm">
                This room is no longer in the directory, so it is inactive.
            </div>
        @endunless

        <div class="text-xs text-base-content/60 break-all">{{ $room->room_dn }}</div>

        <div class="divider m-0"></div>

        @if ($computerNames === null)
            <div role="alert" class="alert alert-soft text-sm" data-pest="computers-unavailable">
                The computers in this room could not be read from the directory. Check the LDAP connection and try again.
            </div>
        @else
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold">
                    {{ $computerNames->count() }} {{ Str::plural('computer', $computerNames->count()) }}
                </h2>
                @if ($online !== null)
                    <span class="badge badge-sm {{ $online > 0 ? 'badge-success' : 'badge-ghost' }}" data-pest="room-online">
                        {{ $online }} of {{ $computerNames->count() }} on now
                    </span>
                @endif
            </div>

            <ul class="list rounded-box bg-base-100" data-pest="room-computers">
                @forelse ($computerNames as $name)
                    @php($status = $statuses[strtolower($name)] ?? null)
                    <li>
                        <a href="{{ route('rooms.computer', [$room, $name]) }}"
                            class="list-row items-center transition-colors hover:bg-base-200/60">
                            <div class="flex size-8 items-center justify-center rounded-box bg-base-200 relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                                </svg>
                                @if ($statuses !== null)
                                    <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full border border-base-100 {{ ($status['online'] ?? false) ? 'bg-success' : 'bg-base-content/25' }}"
                                        title="{{ ($status['online'] ?? false) ? 'On' : ($status ? 'Off' : 'Never connected to Foghorn') }}"></span>
                                @endif
                            </div>
                            <div class="list-col-grow min-w-0">
                                <div class="font-mono text-sm">{{ $name }}</div>
                                @if ($status && ($status['online'] ?? false) && filled($status['user'] ?? null))
                                    <div class="text-xs text-base-content/60 truncate">{{ $status['user'] }} signed in</div>
                                @elseif ($statuses !== null && !$status)
                                    <div class="text-xs text-base-content/40">No Foghorn client</div>
                                @endif
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4 text-base-content/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                            </svg>
                        </a>
                    </li>
                @empty
                    <li class="list-row justify-center text-sm text-base-content/60">
                        There are no computers directly in this room.
                    </li>
                @endforelse
            </ul>
        @endif
    </x-card>

    @if ($canControl)
        <x-card class="max-w-4xl justify-self-center-safe mt-2" data-pest="room-foghorn">
            <x-slot name="header">Foghorn alerts</x-slot>

            @if (!$foghornReady)
                <div role="alert" class="alert alert-soft text-sm">
                    Foghorn is not connected yet.
                    @role('admin')
                        Connect it in the Foghorn card on the <a href="{{ route('admin') }}" class="link">admin page</a>.
                    @else
                        Ask an administrator to connect it.
                    @endrole
                </div>
            @elseif ($computerNames === null || $computerNames->isEmpty())
                <div role="alert" class="alert alert-soft text-sm">
                    There are no computers to send to in this room.
                </div>
            @else
                <x-foghorn.active-locks :locks="$activeLocks" />

                <p class="text-xs text-base-content/60">
                    Goes to the {{ $computerNames->count() }} {{ Str::plural('computer', $computerNames->count()) }}
                    in this room, by name. To reach one computer, click it above.
                </p>

                <form method="POST" action="{{ route('rooms.foghorn.alert', $room) }}" class="flex flex-col gap-3"
                    data-pest="foghorn-alert-form">
                    @csrf
                    <x-foghorn.alert-fields :options="$formOptions" />
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">Send alert</button>
                    </div>
                </form>

                @if ($canLock)
                    <div class="divider m-0"></div>
                    <form method="POST" action="{{ route('rooms.foghorn.lock', $room) }}" class="flex flex-col gap-2"
                        data-pest="foghorn-lock-form">
                        @csrf
                        <x-foghorn.lock-fields />
                        <div>
                            <button type="submit" class="btn btn-secondary btn-sm">Lock every screen in this room</button>
                        </div>
                    </form>
                @endif
            @endif
        </x-card>
    @endif
</x-layout.layout>
