<nav class="flex flex-col whitespace-nowrap">
    <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40 px-4 pt-3 pb-1">
        {{ Str::before(Auth::user()->name ?? 'Guest', ' ') ?? 'Guest' }} - {{ Auth::user()->access_level ?? 8 }}
    </p>

    <x-sidebar.sidebar-link href="/" access="8">
        <x-slot name="icon">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </x-slot>
        Home
    </x-sidebar.sidebar-link>

    <x-sidebar.sidebar-link href="/profile" access="7">
        <x-slot name="icon">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </x-slot>
        Profile
    </x-sidebar.sidebar-link>

    <x-sidebar.sidebar-link href="/admin" access="1">
        <x-slot name="icon">
            <!-- you can add an admin icon here if you want -->
        </x-slot>
        Admin
    </x-sidebar.sidebar-link>

    {{-- Extra items injected per-page --}}
    {{ $slot ?? '' }}
</nav>
