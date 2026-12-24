<x-layout.layout>
    <div class="flex min-h-[calc(100vh-12rem)] items-center justify-center px-4">
        <div class="card w-full max-w-sm border border-base-content/10 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div>
                    <h1 class="text-lg font-semibold text-base-content">Two-factor authentication</h1>
                    <p class="mt-1 text-sm text-base-content/70">
                        Enter the verification code from your authenticator app to finish signing in.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('two-factor.login.store') }}"
                    class="flex flex-col gap-3"
                    x-data="{ usingRecoveryCode: false }"
                >
                    @csrf

                    {{-- Toggle the active credential field so only an authenticator or recovery code is submitted. --}}
                    <div class="form-control gap-1" x-show="! usingRecoveryCode">
                        <label for="code" class="label py-0">
                            <span class="label-text text-xs font-medium">Authenticator code</span>
                        </label>
                        <input
                            id="code"
                            type="text"
                            name="code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            class="input-bordered input w-full input-sm"
                            :disabled="usingRecoveryCode"
                            :required="! usingRecoveryCode"
                            autofocus
                        />
                    </div>

                    <div class="form-control gap-1" x-show="usingRecoveryCode" x-cloak>
                        <label for="recovery_code" class="label py-0">
                            <span class="label-text text-xs font-medium">Recovery code</span>
                        </label>
                        <input
                            id="recovery_code"
                            type="text"
                            name="recovery_code"
                            autocomplete="off"
                            class="input-bordered input w-full input-sm"
                            :disabled="! usingRecoveryCode"
                            :required="usingRecoveryCode"
                        />
                    </div>

                    <button
                        type="button"
                        class="btn self-start btn-ghost btn-sm"
                        @click="usingRecoveryCode = ! usingRecoveryCode"
                    >
                        <span x-text="usingRecoveryCode ? 'Use authenticator code' : 'Use a recovery code'"></span>
                    </button>

                    <button type="submit" class="btn w-full btn-primary btn-sm">Verify and sign in</button>
                </form>

                <a href="{{ route('login') }}" class="link text-center text-sm link-hover">Back to sign in</a>
            </div>
        </div>
    </div>
</x-layout.layout>
