{{-- On small screens this backdrop closes the open drawer when the user taps outside it. --}}
<div
    x-show="sidebarOpen"
    x-transition:enter="transition-opacity duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="sidebarOpen = false"
    class="fixed inset-0 z-20 bg-black/50 md:hidden"
></div>

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-30 flex flex-col overflow-hidden border-r border-base-content/15 bg-base-100 transition-[width,transform] duration-200 ease-in-out md:relative md:inset-y-auto md:left-auto md:z-auto md:shrink-0"
    :class="{
        'md:w-[12.5%]': sidebarOpen,
        'md:w-0 md:border-r-0': ! sidebarOpen,
        'translate-x-0': sidebarOpen,
        '-translate-x-full': ! sidebarOpen,
    }"
>
    <div class="w-64 flex-1 py-2 whitespace-nowrap md:w-auto md:min-w-[12.5vw]">
        <x-layout.sidebar.sidebar-nav> {{ $sidebar ?? '' }} </x-layout.sidebar.sidebar-nav>
    </div>
</aside>
