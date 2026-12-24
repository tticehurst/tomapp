<nav class="navbar bg-primary px-3 py-0 text-primary-content" style="min-height: 2.75rem">
    <div class="navbar-start gap-1">
        <button
            @click="sidebarOpen = ! sidebarOpen"
            data-pest="sidebar-button"
            class="btn btn-ghost px-2 text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content"
            :aria-expanded="sidebarOpen.toString()"
            aria-controls="sidebar"
            aria-label="Toggle sidebar"
        >
            <x-heroicon-o-bars-3 class="h-5 w-5" aria-hidden="true" />
        </button>
        <a
            data-pest="navbar-site-title"
            href="/"
            class="ml-1 text-base font-semibold tracking-tight text-primary-content transition-colors hover:text-primary-content/80"
        >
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
            <div class="flex flex-row items-center text-xs text-primary-content/80">
                <img
                    src="{{ Auth::user()->profile_icon }}"
                    alt="Profile Icon"
                    data-pest="profile-picture-navbar"
                    class="mr-2 size-6 rounded-box"
                />
                <p data-pest="username-navbar">
                    {{ Str::ucfirst(Str::before(Auth::user()->name ?? 'Guest', ' ')) }} -
                    {{-- A missing login timestamp is represented as zero for the timer's initial state. --}}
                    <span
                        data-pest="navbar-login-timer"
                        x-data="loginTimer({{ Auth::user()->logged_in_at?->timestamp ?? 0 }})"
                    >
                        Logged in <span x-text="diff"></span>
                    </span>
                </p>
                @if (Auth::user()?->ldap)
                    <span data-pest="ldap-badge" class="ml-2 badge badge-xs badge-secondary">LDAP</span>
                @endif
                </p>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    data-pest="logout-navbar"
                    type="submit"
                    class="btn btn-ghost text-xs font-normal text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content"
                >
                    Logout
                </button>
            </form>
        @else
            <a
                href="{{ route('login') }}"
                class="btn btn-ghost text-xs font-normal text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content"
            >
                Sign In
            </a>
            {{-- <a dusk="register-navbar" href="{{ route('register') }}"
                class="btn btn-sm bg-primary-content/15 hover:bg-primary-content/25 text-primary-content border-primary-content/30 text-xs font-normal">
                Sign Up
            </a> --}}
        @endauth
    </div>
</nav>
