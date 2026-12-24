{{-- A generated secret is not active until the user confirms a valid authenticator code. --}}
@php
    $_2faEnabled = $user->hasEnabledTwoFactorAuthentication();
    $_2faPending = ! empty($user->two_factor_secret) && ! $_2faEnabled;
@endphp

@if (! auth()->user()->is($user))
    <x-common.status-badge
        :type="$_2faEnabled ? 'success' : 'error'"
        :text="'2FA '.($_2faEnabled ? 'Enabled' : 'Disabled')"
    />
@else
    <div
        x-data="twoFactorSettings"
        data-csrf-token="{{ csrf_token() }}"
        data-confirm-password-url="{{ route('password.confirm.store') }}"
        data-enable-url="{{ route('two-factor.enable') }}"
        data-confirm-two-factor-url="{{ route('two-factor.confirm') }}"
        data-disable-url="{{ route('two-factor.disable') }}"
        data-qr-code-url="{{ route('two-factor.qr-code') }}"
        data-secret-key-url="{{ route('two-factor.secret-key') }}"
        data-recovery-codes-url="{{ route('two-factor.recovery-codes') }}"
        data-enabled="{{ $_2faEnabled ? 'true' : 'false' }}"
        data-pending="{{ $_2faPending ? 'true' : 'false' }}"
        class="flex flex-col gap-4"
    >
        <div class="flex items-center gap-2">
            <span class="font-semibold">Status</span>
            <x-common.status-badge type="success" text="Enabled" x-show="enabled" x-cloak />
            <x-common.status-badge type="warning" text="Setup incomplete" x-show="! enabled && pending" x-cloak />
            <x-common.status-badge type="error" text="Disabled" x-show="! enabled && ! pending" x-cloak />
        </div>

        <div role="alert" class="alert py-2 alert-error" x-show="error" x-cloak>
            <span x-text="error"></span>
        </div>

        <form class="flex flex-col gap-3" x-show="! confirmed" @submit.prevent="confirmAccess" x-cloak>
            @csrf
            <p class="text-sm text-base-content/70">
                Confirm your password before viewing or changing your two-factor settings.
            </p>
            <label class="form-control gap-1">
                <input
                    type="password"
                    class="input-bordered input"
                    placeholder="Password"
                    autocomplete="current-password"
                    x-model="password"
                    required
                />
            </label>
            <button type="submit" class="btn self-start btn-primary btn-sm" :disabled="busy">
                <span x-show="! busy">Confirm password</span>
                <span x-show="busy" class="loading loading-xs loading-spinner"></span>
            </button>
        </form>

        <div class="flex flex-col gap-4" x-show="confirmed" x-cloak>
            <div class="flex flex-wrap gap-2" x-show="! enabled">
                <div class="flex-1">
                    <p
                        class="font-medium"
                        x-text="
                            pending
                                ? 'Finish setting up two-factor authentication'
                                : 'Protect your account with two-factor authentication'
                        "
                    ></p>
                    <p class="text-sm text-base-content/70">
                        Use an authenticator app to generate a time-based sign-in code.
                    </p>
                </div>
                <button type="button" class="btn btn-primary btn-sm" @click="startSetup" :disabled="busy">
                    <span x-show="! busy" x-text="pending ? 'Continue setup' : 'Enable 2FA'"></span>
                    <span x-show="busy" class="loading loading-xs loading-spinner"></span>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3" x-show="enabled">
                <p class="text-sm text-base-content/70">Your account requires an authenticator code at sign-in.</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn btn-error btn-sm"
                        @click="
                            error = '';
                            disableStep = 1;
                            $refs.disableModal.showModal();
                        "
                    >
                        Disable 2FA
                    </button>
                </div>
            </div>
        </div>

        <dialog
            class="modal"
            x-ref="setupModal"
            @close="
                secret = '';
                qrImage = '';
                code = '';
                error = '';
            "
        >
            <div class="modal-box">
                <h3 class="text-lg font-bold">Set up two-factor authentication</h3>
                <p class="py-2 text-sm text-base-content/70">
                    Scan this QR code with your authenticator app. If you cannot scan it, enter the setup key manually.
                </p>
                <div role="alert" class="alert py-2 alert-error" x-show="error" x-cloak>
                    <span x-text="error"></span>
                </div>
                <div class="flex justify-center py-3">
                    <img :src="qrImage" alt="Authenticator setup QR code" class="max-w-52 bg-white p-2" />
                </div>
                <div class="form-control gap-1">
                    <span class="label-text font-semibold">Setup key</span>
                    <code class="rounded bg-base-200 p-2 break-all select-all" x-text="secret"></code>
                </div>
                <form class="mt-4 flex flex-col gap-3" @submit.prevent="confirmTwoFactor">
                    @csrf
                    <label class="form-control gap-1">
                        <input
                            type="text"
                            class="input-bordered input"
                            placeholder="Authenticator Code"
                            x-model="code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            required
                        />
                    </label>
                    <div class="modal-action">
                        <button type="button" class="btn btn-ghost" @click="$refs.setupModal.close()">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="busy">
                            <span x-show="! busy">Verify and enable</span>
                            <span x-show="busy" class="loading loading-xs loading-spinner"></span>
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog class="modal" x-ref="codesModal" @close="recoveryCodesList = []">
            <div class="modal-box">
                <h3 class="text-lg font-bold">Save your backup codes</h3>
                <p class="py-3 text-sm text-base-content/80">
                    Store these codes somewhere safe and private. Each code can be used once if you lose access to your
                    authenticator. Anyone with these codes can access your account.
                </p>
                <ul class="grid grid-cols-1 gap-2 font-mono text-sm sm:grid-cols-2">
                    <template x-for="code in recoveryCodesList" :key="code">
                        <li class="rounded bg-base-200 p-2 select-all" x-text="code"></li>
                    </template>
                </ul>
                <div class="modal-action">
                    <button type="button" class="btn btn-outline" @click="downloadRecoveryCodes">Download CSV</button>
                    <button type="button" class="btn btn-primary" @click="$refs.codesModal.close()">Done</button>
                </div>
            </div>
        </dialog>

        <dialog
            class="modal"
            x-ref="disableModal"
            @close="
                disableStep = 1;
                error = '';
            "
        >
            <div class="modal-box">
                <h3 class="text-lg font-bold">Disable two-factor authentication?</h3>
                <div role="alert" class="mt-3 alert py-2 alert-error" x-show="error" x-cloak>
                    <span x-text="error"></span>
                </div>
                <div x-show="disableStep === 1" x-transition>
                    <p class="py-4 text-sm text-base-content/80">
                        Disabling 2FA removes the extra sign-in verification from your account. Your account will rely
                        only on your password, making it less secure.
                    </p>
                    <div class="modal-action">
                        <button type="button" class="btn btn-ghost" @click="$refs.disableModal.close()">Cancel</button>
                        <button type="button" class="btn btn-warning" @click="disableStep = 2">Yes, continue</button>
                    </div>
                </div>
                <div x-show="disableStep === 2" x-transition>
                    <p class="py-4 text-sm text-base-content/80">
                        <strong>Final confirmation:</strong> Confirm that you understand sign-ins will no longer require
                        an authenticator code.
                    </p>
                    <div class="modal-action">
                        <button type="button" class="btn btn-ghost" @click="$refs.disableModal.close()">Cancel</button>
                        <button type="button" class="btn btn-error" @click="disableTwoFactor" :disabled="busy">
                            Confirm — Disable 2FA
                        </button>
                    </div>
                </div>
            </div>
        </dialog>
    </div>
@endif
