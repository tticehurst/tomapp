<nav class="navbar bg-primary text-primary-content px-3 py-0" style="min-height: 2.75rem">
    <div class="navbar-start gap-1">
        <button
            @click="sidebarOpen = !sidebarOpen"
            data-pest="sidebar-button"
            class="btn btn-ghost text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content px-2"
            :aria-expanded="sidebarOpen.toString()"
            aria-controls="sidebar"
            aria-label="Toggle sidebar">
            <x-heroicon-o-bars-3 class="h-5 w-5" aria-hidden="true" />
        </button>
        <a
            data-pest="navbar-site-title"
            href="/"
            class="text-primary-content hover:text-primary-content/80 ml-1 text-base font-semibold tracking-tight transition-colors">
            {{ config("app.name") }}
        </a>
    </div>
    <div class="navbar-center">
        <p data-pest="navbar-page-title" class="text-primary-content/70 text-base">
            {{
                request()->routeIs("welcome")
                    ? "Welcome"
                    : Str::replace(".", " / ", Str::headline(Route::currentRouteName()))
            }}
        </p>
    </div>
    <div class="navbar-end gap-1">
        @auth
            <div class="text-primary-content/80 flex flex-row items-center text-xs">
                <img
                    src="{{ Auth::user()->profile_icon }}"
                    alt="Profile Icon"
                    data-pest="profile-picture-navbar"
                    class="rounded-box mr-2 size-6" />
                <p data-pest="username-navbar">
                    {{ Str::ucfirst(Str::before(Auth::user()->name ?? "Guest", " ")) }} -
                    <span
                        data-pest="navbar-login-timer"
                        x-data="loginTimer({{ Auth::user()->logged_in_at?->timestamp ?? 0 }})">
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
                <button
                    data-pest="logout-navbar"
                    type="submit"
                    class="btn btn-ghost text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content text-xs font-normal">
                    Logout
                </button>
            </form>
        @else
            <a
                href="{{ route('login') }}"
                class="btn btn-ghost text-primary-content/80 btn-sm hover:bg-primary-content/10 hover:text-primary-content text-xs font-normal">
                Sign In
            </a>
            {{-- <a dusk="register-navbar" href="{{ route('register') }}"
                class="btn btn-sm bg-primary-content/15 hover:bg-primary-content/25 text-primary-content border-primary-content/30 text-xs font-normal">
                Sign Up
            </a> --}}
        @endauth
    </div>
</nav>
