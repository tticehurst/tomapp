<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ config('app.name') }}</title>
    <script>
        (function () {
            try {
                // The saved preference wins over the server default; media preference is the first-visit fallback.
                const storedTheme = localStorage.getItem('theme');
                if (storedTheme) {
                    document.documentElement.setAttribute('data-theme', storedTheme);
                } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="flex min-h-screen flex-col bg-base-200 font-sans text-sm"
    x-data="{ sidebarOpen: window.innerWidth >= 768 }"
>
    @if (session('success'))
        <div class="toast toast-center toast-top z-50">
            <div class="alert animate-fade-out alert-success shadow-md">
                <x-heroicon-o-check-circle class="h-5 w-5 shrink-0 stroke-current" aria-hidden="true" />
                @if (is_array(session('success')))
                    <ul>
                        @foreach (session('success') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @else
                    <span>{{ session('success') }}</span>
                @endif
            </div>
        </div>
    @endif
    {{-- The view composer may provide a request-scoped status; retain the session message when it has none. --}}
    @if ($ldapConnectionError ?? session('ldap_connection_error'))
        <div class="toast toast-center toast-top z-50">
            <div class="flex flex-col gap-2">
                <div class="alert alert-error shadow-md">
                    <x-heroicon-o-x-circle class="h-5 w-5 shrink-0 stroke-current" aria-hidden="true" />
                    <span>{{ $ldapConnectionError ?? session('ldap_connection_error') }}</span>
                </div>
            </div>
        </div>
    @endif
    @if ($errors->isNotEmpty())
        <div class="toast toast-center toast-top z-50">
            <div class="flex flex-col gap-2">
                @foreach ($errors->all() as $error)
                    <div class="alert animate-fade-out alert-error shadow-md">
                        <x-heroicon-o-x-circle class="h-5 w-5 shrink-0 stroke-current" aria-hidden="true" />
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    {{ $slot ?? '' }}
</body>
