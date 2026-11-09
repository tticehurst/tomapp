@include('cookie-consent::index')

<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <script>
        (function() {
            try {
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

<body class="min-h-screen flex flex-col bg-base-200 font-sans text-sm" x-data="{ sidebarOpen: window.innerWidth >= 768 }">
    @if (session('success'))
        <div class="toast toast-top toast-center z-50">
            <div class="alert alert-success shadow-md animate-fade-out">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 stroke-current" fill="none"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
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

    @if ($ldapConnectionError ?? session('ldap_connection_error'))
        <div class="toast toast-top toast-center z-50">
            <div class="flex flex-col gap-2">

                <div class="alert alert-error shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 stroke-current" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ $ldapConnectionError ?? session('ldap_connection_error') }}</span>
                </div>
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
    {{ $slot ?? '' }}
</body>
