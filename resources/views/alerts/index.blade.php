<x-layout.layout>
    <div class="max-w-4xl justify-self-center-safe w-full">
        <x-foghorn.nav />

        <x-card class="max-w-4xl">
            <x-slot name="header">
                <div>
                    <h1 class="text-2xl font-bold">Alert history</h1>
                    <p class="text-sm font-normal text-base-content/60">
                        @can('alerts:all rooms')
                            Every alert sent from {{ config('app.name') }}.
                        @else
                            The alerts you have sent.
                        @endcan
                        Open one to see who has seen it and what they replied.
                    </p>
                </div>
            </x-slot>

            <ul class="list rounded-box bg-base-100" data-pest="alert-history">
                @forelse ($alerts as $alert)
                    <li>
                        <a href="{{ route('alerts.show', $alert) }}" class="list-row items-center hover:bg-base-200/60">
                            <div class="list-col-grow min-w-0">
                                <div class="font-medium truncate">{{ $alert->title }}</div>
                                <div class="text-xs text-base-content/60 truncate">
                                    to {{ $alert->target_label }}
                                    @if ($alert->user)
                                        · by {{ $alert->user->name }}
                                    @endif
                                </div>
                            </div>
                            @if ($alert->finished_at)
                                <span class="badge badge-sm badge-ghost">Recalled</span>
                            @endif
                            <span class="text-xs text-base-content/50 whitespace-nowrap"
                                title="{{ $alert->created_at->timezone(config('app.timezone'))->format('j M Y H:i') }}">
                                {{ $alert->created_at->diffForHumans() }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="list-row justify-center text-sm text-base-content/60">Nothing sent yet.</li>
                @endforelse
            </ul>
            <x-pagination :paginator="$alerts" />
        </x-card>
    </div>
</x-layout.layout>
