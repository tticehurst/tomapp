<nav class="flex h-full flex-col whitespace-nowrap">
    <p class="text-base-content/40 px-4 pt-3 pb-1 text-xs font-semibold tracking-widest uppercase">Navigation</p>

    <x-layout.sidebar.sidebar-link data-pest="sidebar-home" href="/">
        <x-slot name="icon">
            <x-heroicon-o-home class="h-4 w-4" aria-hidden="true" />
        </x-slot>
        Home
    </x-layout.sidebar.sidebar-link>

    @auth
        <x-layout.sidebar.sidebar-link data-pest="sidebar-profile" href="/profile">
            <x-slot name="icon">
                <x-heroicon-o-user class="h-4 w-4" aria-hidden="true" />
            </x-slot>
            Profile
        </x-layout.sidebar.sidebar-link>

        @if (Auth::user()->hasPermissionTo("access:admin"))
            <div class="border-base-content/15 m-2 my-2 border-t"></div>

            <x-layout.sidebar.sidebar-link data-pest="sidebar-admin" href="/admin" access="settings">
                <x-slot name="icon">
                    <x-heroicon-o-cog-6-tooth class="h-4 w-4" aria-hidden="true" />
                </x-slot>
                Settings
            </x-layout.sidebar.sidebar-link>

            <x-layout.sidebar.sidebar-link data-pest="sidebar-logs" href="/admin/logs" access="admin">
                <x-slot name="icon">
                    <x-heroicon-o-clipboard-document-list class="h-4 w-4" aria-hidden="true" />
                </x-slot>
                Logs
            </x-layout.sidebar.sidebar-link>
        @endif

        <div class="border-base-content/15 m-2 my-2 border-t"></div>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-reports" href="/reports" access="reports">
            <x-slot name="icon">
                <x-heroicon-o-document-text class="h-4 w-4" aria-hidden="true" />
            </x-slot>
            Reports
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-inventory" href="/inventory" access="inventory">
            <x-slot name="icon">
                <x-heroicon-o-archive-box class="h-4 w-4" aria-hidden="true" />
            </x-slot>
            Inventory
        </x-layout.sidebar.sidebar-link>

        <x-layout.sidebar.sidebar-link data-pest="sidebar-register" href="/register" access="admin">
            <x-slot name="icon">
                <x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />
            </x-slot>
            Add local user
        </x-layout.sidebar.sidebar-link>

        {{-- {{ $slot ?? '' }} --}}
    @endauth

    <div
        x-data="{
            isDark: document.documentElement.getAttribute('data-theme') === 'dark'
        }"
        x-init="
            const observer = new MutationObserver(() => {
                isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            });
            observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        "
        class="border-base-content/10 mt-auto w-full overflow-hidden border-t p-4">
        <div class="group flex w-full items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-3">
                <div class="h-4 w-4 shrink-0">
                    <x-heroicon-o-sun x-show="!isDark" class="h-4 w-4 text-orange-400" aria-hidden="true" />
                    <x-heroicon-o-moon x-show="isDark" x-cloak class="h-4 w-4 text-indigo-300" aria-hidden="true" />
                </div>
                <span
                    data-pest="sidebar-theme-text"
                    class="truncate text-sm font-medium"
                    x-text="isDark ? 'Dark Mode' : 'Light Mode'"></span>
            </div>

            <input
                data-pest="sidebar-theme-toggle"
                type="checkbox"
                class="toggle toggle-primary toggle-sm shrink-0"
                data-toggle-theme="dark,light"
                data-act-class="ACTIVECLASS"
                x-model="isDark" />
        </div>
    </div>
</nav>
