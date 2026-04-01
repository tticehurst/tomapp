<!DOCTYPE html>
<html lang="en" data-theme="tomapp">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen flex flex-col bg-base-200 font-sans text-sm" x-data="{ sidebarOpen: true }">

    <!-- Navbar -->
    <nav class="navbar bg-primary text-primary-content px-3 py-0" style="min-height: 2.75rem;">
        <div class="navbar-start gap-1">
            <button @click="sidebarOpen = !sidebarOpen"
                class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 px-2"
                :aria-expanded="sidebarOpen.toString()" aria-controls="sidebar" aria-label="Toggle sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <a href="/"
                class="font-semibold text-base tracking-tight text-primary-content hover:text-primary-content/80 transition-colors ml-1">
                {{ config('app.name') }}
            </a>
            <p> - {{ request()->routeIs('welcome') ? 'Welcome' : Str::headline(Route::currentRouteName()) }}</p>
        </div>
        <div class="navbar-end gap-1">
            @auth
                <div class="text-xs text-primary-content/80 flex flex-row items-center">
                    <img src="{{ Auth::user()->profile_icon }}" alt="Profile Icon" class="size-6 rounded-box mr-2">
                    <p>
                        {{ Str::before(Auth::user()->name ?? 'Guest', ' ') }} -
                        <span x-data="loginTimer({{ Auth::user()->logged_in_at?->timestamp ?? 0 }})">
                            Logged in <span x-text="diff"></span>
                        </span>
                    </p>
                    {{-- static one --}}
                    {{-- Logged in at: {{ Auth::user()->logged_in_at?->diffForHumans() ?? 'N/A' }} --}}
                    </p>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 text-xs font-normal">
                        Logout
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                    class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 text-xs font-normal">
                    Sign In
                </a>
                <a href="{{ route('register') }}"
                    class="btn btn-sm bg-primary-content/15 hover:bg-primary-content/25 text-primary-content border-primary-content/30 text-xs font-normal">
                    Sign Up
                </a>
            @endauth
        </div>
    </nav>

    <!-- Success Toast -->
    @if (session('success'))
        <div class="toast toast-top toast-center z-50">
            <div class="alert alert-success shadow-md animate-fade-out">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 stroke-current" fill="none"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    <!-- Shell: sidebar + content -->
    <div class="flex flex-1">

        <!-- Sidebar -->
        <aside id="sidebar"
            class="bg-base-100 border-r border-base-content/15 shrink-0 flex flex-col overflow-hidden transition-[width] duration-200 ease-in-out"
            :class="sidebarOpen ? 'w-[12.5%]' : 'w-0 border-r-0'">
            <div class="flex-1 py-2 min-w-[12.5vw] whitespace-nowrap">
                <x-sidebar>
                    {{ $sidebar ?? '' }}
                </x-sidebar>
            </div>
        </aside>

        <!-- Main column -->
        <div class="flex flex-col flex-1 min-w-0">
            <main class="flex-1 p-6 bg-base-200">
                {{ $slot }}
            </main>

            <footer
                class="px-6 py-3 bg-base-100 border-t border-base-content/15 text-base-content/45 text-xs flex items-center">
                <span>© {{ date('Y') }} {{ config('app.name') }} -
                    <a href="https://github.com/tticehurst/tomapp/commit/{{ env('COMMIT_REF') }}" target="_blank"
                        rel="noopener noreferrer"
                        class="underline text-secondary hover:text-secondary/80 transition-colors">
                        #{{ Str::limit(env('COMMIT_REF'), 7, '') }}
                    </a>
                </span>
            </footer>
        </div>

    </div>

</body>

</html>
