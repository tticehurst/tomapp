<x-layout.layout>
    <div class="max-w-4xl justify-self-center-safe w-full">
        <x-foghorn.nav />

        <x-card class="max-w-4xl">
            <x-slot name="header">
                <div>
                    <h1 class="text-2xl font-bold">Screen locks</h1>
                    <p class="text-sm font-normal text-base-content/60">
                        Locks in force that you can lift. Each lifts itself at the time shown.
                    </p>
                </div>
            </x-slot>

            @if ($locks->isEmpty())
                <p class="text-sm text-base-content/60" data-pest="no-locks">No screens are locked.</p>
            @else
                <x-foghorn.active-locks :locks="$locks" />
            @endif

            @can('alerts:lock screens')
                <div>
                    <a href="{{ route('alerts.create') }}" class="btn btn-secondary btn-sm">Lock screens…</a>
                </div>
            @endcan
        </x-card>
    </div>
</x-layout.layout>
