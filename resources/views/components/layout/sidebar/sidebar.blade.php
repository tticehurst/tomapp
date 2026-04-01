<div x-show="sidebarOpen" x-transition:enter="transition-opacity duration-200" x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity duration-200"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="sidebarOpen = false"
    class="fixed inset-0 bg-black/50 z-20 md:hidden">
</div>

<aside id="sidebar"
    class="top-11 bg-base-100 border-r border-base-content/15 flex flex-col overflow-hidden transition-[width,transform] duration-200 ease-in-out
           fixed inset-y-0 left-0 z-30
           md:relative md:inset-y-auto md:left-auto md:z-auto md:shrink-0"
    :class="{
        // Desktop: width toggle
        'md:w-[12.5%]': sidebarOpen,
        'md:w-0 md:border-r-0': !sidebarOpen,
        // Mobile: translate toggle, fixed width
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
    }">
    <div class="flex-1 py-2 w-64 md:w-auto md:min-w-[12.5vw] whitespace-nowrap">
        <x-layout.sidebar.sidebar-nav>
            {{ $sidebar ?? '' }}
        </x-layout.sidebar.sidebar-nav>
    </div>
</aside>
