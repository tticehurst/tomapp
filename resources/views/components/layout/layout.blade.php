<x-layout.boilerplate>
    <x-layout.navbar.navbar></x-layout.navbar.navbar>

    <div class="flex flex-1 relative">

        <x-layout.sidebar.sidebar>
            <x-slot name="sidebar">
                {{ $sidebar ?? '' }}
            </x-slot>
        </x-layout.sidebar.sidebar>

        <div class="flex flex-col flex-1 min-w-0">
            <main class="flex-1 p-6 bg-base-200">
                {{ $slot }}
            </main>

            <footer
                class="px-6 py-3 bg-base-100 border-t border-base-content/15 text-base-content/45 text-xs flex items-center">
                @php
                    $commitFilePath = base_path('COMMIT_REF');
                    $commitRef = file_exists($commitFilePath) ? trim(file_get_contents($commitFilePath)) : 'unknown';
                    $shortRef = Str::limit($commitRef, 7, '');
                @endphp

                <span>© {{ date('Y') }} {{ config('app.name') }} -
                    <a href="https://github.com/tticehurst/tomapp/commit/{{ $commitRef }}" target="_blank"
                        rel="noopener noreferrer"
                        class="underline text-secondary hover:text-secondary/80 transition-colors">
                        #{{ $shortRef }}
                    </a>
                </span>
            </footer>
        </div>
    </div>
</x-layout.boilerplate>
