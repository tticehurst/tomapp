@props(['rooms', 'computerCounts', 'managerOptions'])

<x-card.card data-pest="admin-rooms">
    <x-slot name="header">
        <div class="flex flex-row items-center justify-between gap-2">
            <span>Manage rooms</span>
            <form method="POST" action="{{ route('admin.rooms.import') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm" title="Rooms are also imported every hour">
                    Import from LDAP now
                </button>
            </form>
        </div>
    </x-slot>
    <div class="divider m-0"></div>

    <ul class="flex flex-col">
        @forelse ($rooms as $room)
            @php($count = $computerCounts[$room->id] ?? null)
            <li class="flex flex-col gap-2 py-3" data-pest="admin-room-{{ $room->id }}">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold truncate flex items-center gap-2">
                            <span class="{{ $room->room_active ? '' : 'opacity-50' }}">{{ $room->room_name }}</span>
                            @if ($room->room_active)
                                <span class="badge badge-sm badge-success">Active</span>
                            @else
                                <span class="badge badge-sm badge-ghost">Inactive</span>
                            @endif
                            <span class="badge badge-sm badge-outline">
                                @if ($count === null)
                                    ? computers
                                @else
                                    {{ $count }} {{ Str::plural('computer', $count) }}
                                @endif
                            </span>
                        </div>
                        <div class="text-xs text-base-content/60 truncate" title="{{ $room->room_dn }}">
                            {{ $room->room_dn }}
                        </div>
                    </div>

                    <div class="flex gap-2 shrink-0">
                        <a href="{{ route('rooms.show', $room) }}" class="btn btn-ghost btn-sm">Open</a>
                        <form method="POST" action="{{ route('admin.rooms.active', $room) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="room_active" value="{{ $room->room_active ? 0 : 1 }}" />
                            <button type="submit" class="btn btn-sm {{ $room->room_active ? 'btn-warning' : 'btn-success' }}">
                                {{ $room->room_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </div>
                </div>

                <details class="collapse collapse-arrow bg-base-200/60 rounded-box">
                    <summary class="collapse-title text-xs min-h-0 py-2">
                        Managers:
                        @if ($room->managedBy->isEmpty())
                            <span class="text-base-content/60">nobody</span>
                        @else
                            {{ $room->managedBy->pluck('name')->sort()->join(', ') }}
                        @endif
                    </summary>
                    <div class="collapse-content">
                        <form method="POST" action="{{ route('admin.rooms.managers', $room) }}" class="flex flex-col gap-2">
                            @csrf
                            @method('PATCH')
                            <div class="flex flex-col gap-1 max-h-48 overflow-y-auto">
                                @foreach ($managerOptions as $option)
                                    <label class="label cursor-pointer justify-start gap-2 py-0.5">
                                        <input type="checkbox" name="managers[]" value="{{ $option->id }}"
                                            class="checkbox checkbox-xs" @checked($room->managedBy->contains('id', $option->id)) />
                                        <span class="label-text text-xs">{{ $option->name }}
                                            <span class="text-base-content/50">{{ $option->email }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary btn-xs">Save managers</button>
                            </div>
                        </form>
                    </div>
                </details>
            </li>
            <div class="divider m-0"></div>
        @empty
            <li class="py-4 text-center text-sm text-base-content/60">
                No rooms yet. Import them from LDAP: each OU under the rooms OU that holds computers becomes a room.
            </li>
        @endforelse
    </ul>
</x-card.card>
