<!DOCTYPE html>
<html lang="en" data-theme="tomapp">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen flex flex-col bg-base-200 font-sans text-sm" x-data="{ sidebarOpen: window.innerWidth >= 768 }">

    <!-- Navbar -->
    <x-layout.navbar.navbar></x-layout.navbar.navbar>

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


    @if ($errors->isNotEmpty())
        <div class="toast toast-top toast-center z-50">
            <div class="flex flex-col gap-2">
                @foreach ($errors->all() as $error)
                    <div class="alert alert-error shadow-md animate-fade-out">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 stroke-current" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Shell: sidebar + content -->
    <div class="flex flex-1 relative">

        <x-layout.sidebar.sidebar>
            <x-slot name="sidebar">
                {{ $sidebar ?? '' }}
            </x-slot>
        </x-layout.sidebar.sidebar>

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
