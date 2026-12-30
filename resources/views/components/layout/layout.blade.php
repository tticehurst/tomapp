<x-layout.boilerplate>
    <x-layout.navbar.navbar></x-layout.navbar.navbar>

    <div class="relative flex flex-1">
        <x-layout.sidebar.sidebar>
            <x-slot name="sidebar">{{ $sidebar ?? '' }}</x-slot>
        </x-layout.sidebar.sidebar>

        <div class="flex min-w-0 flex-1 flex-col">
            <main class="flex-1 bg-base-200 p-6">{{ $slot }}</main>

            <footer class="flex items-center border-t border-base-content/15 bg-base-100 px-6 py-3 text-xs text-base-content/45">
                <span
                    >© {{ date('Y') }} {{ config('app.name') }} -
                    {{-- <a href="https://github.com/tticehurst/tomapp/commit/{{ $commitRef }}" target="_blank"
                        rel="noopener noreferrer"
                        class="underline text-secondary hover:text-secondary/80 transition-colors">
                        #{{ $shortRef }}
                    </a> --}}
                </span>
            </footer>
        </div>
    </div>
</x-layout.boilerplate>
