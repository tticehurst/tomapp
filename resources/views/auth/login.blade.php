<x-layout.layout>
    <div class="flex min-h-[calc(100vh-12rem)] items-center justify-center">
        {{-- When local auth is disabled, initialize directly into LDAP mode and hide the auth toggle. --}}
        <div
            class="card w-full max-w-sm border border-base-content/10 bg-base-100 shadow-sm"
            x-data="{ isLdap: {{ (bool) $localAuthEnabled === true ? (old('auth_type', 'local') === 'ldap' ? 'true' : 'false') : 'true' }} }"
        >
            <div class="card-body gap-4">
                <div class="flex items-center justify-between">
                    <h1 class="text-lg font-semibold text-base-content">Sign in</h1>
                    <label
                        for="auth_type"
                        class="label {{ (bool) $localAuthEnabled === true ? 'cursor-pointer' : '' }} gap-2 p-0"
                    >
                        @if ((bool) $localAuthEnabled === true)
                            <span class="label-text text-xs font-medium">Local</span>
                            <input
                                id="auth_type"
                                type="checkbox"
                                data-pest="auth_type"
                                value="local"
                                class="toggle toggle-primary toggle-sm"
                                :checked="isLdap"
                                @change="isLdap = $event.target.checked"
                            />
                        @endif

                        <span class="label-text text-xs font-medium">LDAP</span>
                    </label>
                </div>

                <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3">
                    @csrf
                    <input type="hidden" name="auth_type" :value="isLdap ? 'ldap' : 'local'" />

                    {{-- Local login: email field --}}
                    <div class="form-control gap-1" x-show="! isLdap">
                        <label for="email" class="label py-0">
                            <span class="label-text text-xs font-medium">Email</span>
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.com"
                            class="input input-bordered input-sm w-full @error('email') input-error @enderror"
                            :disabled="isLdap"
                            required
                            autofocus
                        />
                        @error('email')
                            <span class="text-xs text-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- LDAP login: username field --}}
                    <div class="form-control gap-1" x-show="isLdap">
                        <label for="username" class="label py-0">
                            <span class="label-text text-xs font-medium">Username</span>
                        </label>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="{{ old('username') }}"
                            placeholder="jdoe"
                            class="input input-bordered input-sm w-full @error('username') input-error @enderror"
                            :disabled="! isLdap"
                            required
                        />
                        @error('username')
                            <span class="text-xs text-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label for="password" class="label py-0">
                            <span class="label-text text-xs font-medium">Password</span>
                        </label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="••••••••"
                            class="input input-bordered input-sm w-full @error('password') input-error @enderror"
                            required
                            minlength="8"
                        />
                        @error('password')
                            <span class="text-xs text-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <label for="remember_me" class="label w-fit cursor-pointer gap-2 p-0">
                        <input
                            id="remember_me"
                            type="checkbox"
                            name="remember"
                            class="checkbox checkbox-xs checkbox-primary"
                        />
                        <span class="label-text text-xs">Remember me</span>
                    </label>

                    <button type="submit" data-pest="login-submit" class="btn mt-1 w-full btn-primary btn-sm">
                        Sign in
                    </button>
                </form>

                {{-- <p class="text-xs text-center text-base-content/50">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="text-primary hover:underline font-medium">Sign up</a>
                </p> --}}
            </div>
        </div>
    </div>
</x-layout.layout>
