<nav class="flex flex-col h-full whitespace-nowrap">
    <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40 px-4 pt-3 pb-1">
        Navigation
    </p>

    <x-layout.sidebar.sidebar-link data-pest="sidebar-home" href="/">
        <x-slot name="icon">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </x-slot>
        Home
    </x-layout.sidebar.sidebar-link>

    @auth
        <x-layout.sidebar.sidebar-link data-pest="sidebar-profile" href="/profile">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </x-slot>
            Profile
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-admin" href="/admin" access="admin">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-slot>
            Admin
        </x-layout.sidebar.sidebar-link>

        <div class="border-t border-base-content/15 my-2 m-2"></div>
        <x-layout.sidebar.sidebar-link data-pest="sidebar-alerts" href="/alerts" access="alerts">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                </svg>
            </x-slot>
            Alerts
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-reports" href="/reports" access="reports">
            <x-slot name="icon">
                {{-- svg of pdf document icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </x-slot>
            Reports
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-inventory" href="/inventory" access="inventory">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M20.25 7.5l-.625 10.125a3 3 0 01-3 3h-9.25a3 3 0 01-3-3L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
            </x-slot>
            Inventory
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-logs" href="/admin/logs" access="admin">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </x-slot>
            Logs
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-register" href="/register" access="admin">
            <x-slot name="icon">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                </svg>
            </x-slot>
            Add local user
        </x-layout.sidebar.sidebar-link>

        {{-- {{ $slot ?? '' }} --}}
    @endauth

    <div x-data="{
        isDark: document.documentElement.getAttribute('data-theme') === 'dark',
    }" x-init="const observer = new MutationObserver(() => {
        isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });"
        class="mt-auto border-t border-base-content/10 p-4 w-full overflow-hidden">
        <div class="flex items-center justify-between gap-2 group w-full">

            <div class="flex items-center gap-3 min-w-0">
                <div class="shrink-0 h-4 w-4">
                    <svg x-show="!isDark" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-orange-400"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707m12.728 12.728L5.121 5.121M19 12a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <svg x-show="isDark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-indigo-300"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </div>
                <span data-pest="sidebar-theme-text" class="text-sm font-medium truncate"
                    x-text="isDark ? 'Dark Mode' : 'Light Mode'"></span>
            </div>

            <input data-pest="sidebar-theme-toggle" type="checkbox" class="toggle toggle-primary toggle-sm shrink-0"
                data-toggle-theme="dark,light" data-act-class="ACTIVECLASS" x-model="isDark" />
        </div>
    </div>
</nav>
