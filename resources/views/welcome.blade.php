<x-layout.layout>
    <div class="flex flex-row gap-2">
        <x-card data-pest="my-rooms-card">
            <x-slot name="header">My rooms</x-slot>

            <ul class="list rounded-box bg-base-100" data-pest="my-rooms">
                @forelse ($rooms as $room)
                    <li class="list-row items-center transition-colors hover:bg-base-200/60">
                        <div class="flex size-10 items-center justify-center rounded-box bg-primary/10 text-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                            </svg>
                        </div>

                        <div class="list-col-grow min-w-0">
                            <div class="font-medium truncate">{{ $room->room_name }}</div>
                            @if (filled($room->room_description))
                                <div class="text-xs text-base-content/60 truncate">{{ $room->room_description }}</div>
                            @endif
                        </div>

                        @php($count = $computerCounts[$room->id] ?? null)
                        <span class="badge badge-sm {{ $count === null ? 'badge-ghost' : 'badge-outline' }}"
                            title="{{ $count === null ? 'Could not read the computers from the directory' : '' }}">
                            @if ($count === null)
                                Computers unavailable
                            @else
                                {{ $count }} {{ Str::plural('computer', $count) }}
                            @endif
                        </span>

                        <a href="{{ route('rooms.show', $room) }}" class="btn btn-primary btn-sm">Open</a>
                    </li>
                @empty
                    <li class="list-row justify-center text-sm text-base-content/60">
                        You don't manage any rooms yet.
                    </li>
                @endforelse
            </ul>
        </x-card>

        <x-card data-pest="my-students-card">
            <x-slot name="header">My students</x-slot>
        </x-card>
    </div>

</x-layout.layout>
