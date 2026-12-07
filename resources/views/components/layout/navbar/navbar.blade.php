<nav class="navbar bg-primary text-primary-content px-3 py-0" style="min-height: 2.75rem;">
    <div class="navbar-start gap-1">
        <button @click="sidebarOpen = !sidebarOpen" data-pest="sidebar-button"
            class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 px-2"
            :aria-expanded="sidebarOpen.toString()" aria-controls="sidebar" aria-label="Toggle sidebar">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <a data-pest="navbar-site-title" href="/"
            class="font-semibold text-base tracking-tight text-primary-content hover:text-primary-content/80 transition-colors ml-1">
            {{ config('app.name') }}
        </a>
    </div>
    <div class="navbar-center">
        <p data-pest="navbar-page-title" class="text-base text-primary-content/70">
            {{ request()->routeIs('welcome') ? 'Welcome' : Str::replace('.', ' / ', Str::headline(Route::currentRouteName())) }}
        </p>
    </div>
    <div class="navbar-end gap-1">
        @auth
            <div class="text-xs text-primary-content/80 flex flex-row items-center">
                <img src="{{ Auth::user()->profile_icon }}" alt="Profile Icon" data-pest="profile-picture-navbar"
                    class="size-6 rounded-box mr-2">
                <p data-pest='username-navbar'>
                    {{ Str::ucfirst(Str::before(Auth::user()->name ?? 'Guest', ' ')) }} -
                    <span data-pest="navbar-login-timer" x-data="loginTimer({{ Auth::user()->logged_in_at?->timestamp ?? 0 }})">
                        Logged in <span x-text="diff"></span>
                    </span>
                </p>
                @if (Auth::user()?->ldap)
                    <span data-pest="ldap-badge" class="badge badge-xs badge-secondary ml-2">LDAP</span>
                @endif
                </p>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button data-pest="logout-navbar" type="submit"
                    class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 text-xs font-normal">
                    Logout
                </button>
            </form>
        @else
            <a href="{{ route('login') }}"
                class="btn btn-ghost btn-sm text-primary-content/80 hover:text-primary-content hover:bg-primary-content/10 text-xs font-normal">
                Sign In
            </a>
            {{-- <a dusk="register-navbar" href="{{ route('register') }}"
                class="btn btn-sm bg-primary-content/15 hover:bg-primary-content/25 text-primary-content border-primary-content/30 text-xs font-normal">
                Sign Up
            </a> --}}
        @endauth
    </div>
</nav>
