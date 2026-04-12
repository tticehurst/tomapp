<x-layout.layout>
    <div class="flex items-center justify-center min-h-[calc(100vh-12rem)]">
        <div class="card bg-base-100 shadow-sm border border-base-content/10 w-full max-w-sm">
            <div class="card-body gap-4">
                <div class="flex items-center justify-between">
                    <h1 class="text-lg font-semibold text-base-content">Sign in</h1>
                    <label class="label cursor-pointer gap-2 p-0">
                        <span class="label-text text-xs font-medium" id="auth-type-label">Local</span>
                        <input type="checkbox" id="ldap-toggle" class="toggle toggle-primary toggle-sm" />
                        <span class="label-text text-xs font-medium">LDAP</span>
                    </label>
                </div>

                <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3" id="login-form">
                    @csrf
                    <input type="hidden" name="auth_type" id="auth_type" value="{{ old('auth_type', 'local') }}" />

                    {{-- Local login: email field --}}
                    <div class="form-control gap-1" id="email-field">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Email</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com"
                            class="input input-bordered input-sm w-full @error('email') input-error @enderror"
                            autofocus />
                        @error('email')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- LDAP login: username field --}}
                    <div class="form-control gap-1 hidden" id="username-field">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Username</span>
                        </label>
                        <input type="text" name="username" value="{{ old('username') }}" placeholder="jdoe"
                            class="input input-bordered input-sm w-full @error('username') input-error @enderror" />
                        @error('username')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Password</span>
                        </label>
                        <input type="password" name="password" placeholder="••••••••"
                            class="input input-bordered input-sm w-full @error('password') input-error @enderror" />
                        @error('password')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <label class="label cursor-pointer gap-2 p-0 w-fit">
                        <input type="checkbox" name="remember" class="checkbox checkbox-xs checkbox-primary" />
                        <span class="label-text text-xs">Remember me</span>
                    </label>

                    <button type="submit" dusk="login-submit" class="btn btn-primary btn-sm w-full mt-1">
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

    <script>
        (function () {
            const toggle = document.getElementById('ldap-toggle');
            const authTypeInput = document.getElementById('auth_type');
            const emailField = document.getElementById('email-field');
            const usernameField = document.getElementById('username-field');

            function applyMode(isLdap) {
                authTypeInput.value = isLdap ? 'ldap' : 'local';

                if (isLdap) {
                    emailField.classList.add('hidden');
                    usernameField.classList.remove('hidden');
                } else {
                    emailField.classList.remove('hidden');
                    usernameField.classList.add('hidden');
                }
            }

            // Restore state from old input on validation failure
            const initialType = authTypeInput.value;
            const isLdapInitial = initialType === 'ldap';
            toggle.checked = isLdapInitial;
            applyMode(isLdapInitial);

            toggle.addEventListener('change', function () {
                applyMode(this.checked);
            });
        })();
    </script>
</x-layout.layout>
