<x-layout.boilerplate>
    <div
        class="mt-10 flex flex-col items-center justify-center px-4"
        x-data="{
        step: 1,
        totalSteps: 3,
        errors: {},
        ldapTesting: false,
        ldapSuccess: false,
        directoryType: 'openldap',
        toast: { show: false, message: '', success: false },
        skipCert: false,
    
        showToast(message, success) {
            this.toast = { show: true, message, success };
            setTimeout(() => this.toast.show = false, 4000);
        },
    
        validate() {
            // Require a successful test for the current connection settings before advancing.
            this.errors = {};
    
            if (this.step === 1) {
                if (! document.querySelector('[name=name]').value.trim())
                    this.errors.name = 'Name is required.';
                const email = document.querySelector('[name=email]').value.trim();
                if (! email)
                    this.errors.email = 'Email is required.';
                else if (! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
                    this.errors.email = 'Must be a valid email.';
                const pw = document.querySelector('[name=password]').value;
                if (! pw)
                    this.errors.password = 'Password is required.';
                else if (pw.length < 8)
                    this.errors.password = 'Password must be at least 8 characters.';
                if (pw !== document.querySelector('[name=password_confirmation]').value)
                    this.errors.password_confirmation = 'Passwords do not match.';
            }
    
            if (this.step === 2) {
                if (! document.querySelector('[name=ip_address]').value.trim())
                    this.errors.ip_address = 'IP address is required.';
                if (! document.querySelector('[name=port]').value.trim())
                    this.errors.port = 'Port is required.';
                if (! document.querySelector('[name=domain_name]').value.trim())
                    this.errors.domain_name = 'Domain name is required.';
                if (! document.querySelector('[name=username]').value.trim())
                    this.errors.username = 'Username is required.';
                if (! document.querySelector('[name=ldap_password]').value.trim())
                    this.errors.ldap_password = 'Password is required.';
                if (! this.ldapSuccess)
                    this.errors.ldap_test = 'You must test and confirm the connection before continuing.';
            }
    
            return Object.keys(this.errors).length === 0;
        },
    
        async testLdap() {
            this.ldapTesting = true;
            // A prior success does not validate settings changed since that test.
            this.ldapSuccess = false;
    
            const body = new FormData();
            body.append('ip_address', document.querySelector('[name=ip_address]').value);
            body.append('port', document.querySelector('[name=port]').value);
            body.append('domain_name', document.querySelector('[name=domain_name]').value);
            body.append('username', document.querySelector('[name=username]').value);
            body.append('ldap_password', document.querySelector('[name=ldap_password]').value);
            body.append('use_starttls', document.querySelector('[name=use_starttls]:checked') ? '1' : '0');
            body.append('use_tls', document.querySelector('[name=use_tls]:checked') ? '1' : '0');
            body.append('skip_certificate_verification', document.querySelector('[name=skip_certificate_verification]:checked') ? '1' : '0');
    
            try {
                const res = await fetch('{{ route('setup.test-ldap') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body,
                });
                const data = await res.json();
                this.ldapSuccess = data.success;
                if (data.success && data.directory_type) {
                    this.directoryType = data.directory_type;
                    const label = data.directory_type === 'activedirectory' ? 'Active Directory' : 'OpenLDAP';
                    this.showToast(data.message + ' Detected: ' + label + '.', true);
                } else {
                    this.showToast(data.message, data.success);
                }
            } catch (e) {
                this.ldapSuccess = false;
                this.showToast('Unexpected error. Please try again.', false);
            } finally {
                this.ldapTesting = false;
            }
        },
    
        next() {
            if (this.validate()) {
                this.step++;
                this.updateReview();
            }
        },
    
        prev() { if (this.step > 1) this.step-- },
    
        updateReview() {
            document.getElementById('review-name').textContent = document.querySelector('[name=name]').value;
            document.getElementById('review-email').textContent = document.querySelector('[name=email]').value;
            document.getElementById('review-domain').textContent = document.querySelector('[name=domain_name]').value;
            document.getElementById('review-ip').textContent = document.querySelector('[name=ip_address]').value;
            document.getElementById('review-port').textContent = document.querySelector('[name=port]').value;
            document.getElementById('review-username').textContent = document.querySelector('[name=username]').value;
            document.getElementById('review-starttls').textContent = document.querySelector('[name=use_starttls]:checked') ? 'Yes' : 'No';
            document.getElementById('review-tls').textContent = document.querySelector('[name=use_tls]:checked') ? 'Yes' : 'No';
            document.getElementById('review-skip-cert').textContent = document.querySelector('[name=skip_certificate_verification]:checked') ? 'Yes' : 'No';
            document.getElementById('review-directory-type').textContent = this.directoryType === 'activedirectory' ? 'Active Directory' : 'OpenLDAP';
        }
    }"
    >
        {{-- Alpine toast --}}
        <div class="toast toast-center toast-top z-50" x-show="toast.show" x-transition>
            <div class="alert shadow-md" :class="toast.success ? 'alert-success' : 'alert-error'">
                <x-heroicon-o-check-circle
                    x-show="toast.success"
                    class="h-5 w-5 shrink-0 stroke-current"
                    aria-hidden="true"
                />
                <x-heroicon-o-x-circle
                    x-show="! toast.success"
                    class="h-5 w-5 shrink-0 stroke-current"
                    aria-hidden="true"
                />
                <span data-pest="toast-message" x-text="toast.message"></span>
            </div>
        </div>

        <div class="card mb-10 w-full max-w-2xl border border-base-content/10 bg-base-100 shadow-sm">
            <div class="ml-5 card-body">
                <h1 class="text-lg font-semibold text-base-content">Welcome to {{ config('app.name') }}!</h1>

                <ul class="steps my-4 steps-horizontal w-full text-xs">
                    <li class="step" :class="step >= 1 ? 'step-primary' : ''">Admin User</li>
                    <li class="step" :class="step >= 2 ? 'step-primary' : ''">Domain Controller</li>
                    <li class="step" :class="step >= 3 ? 'step-primary' : ''">Confirm</li>
                </ul>

                <form
                    method="POST"
                    action="{{ route('setup.store') }}"
                    class="flex flex-col gap-3"
                    @keydown.enter="
                        if (step < totalSteps) {
                            $event.preventDefault();
                            next();
                        }
                    "
                >
                    @csrf

                    {{-- Step 1: Admin User --}}
                    <div x-show="step === 1" x-transition>
                        <div class="divider text-xs">Create the first admin user</div>
                        <div class="flex flex-col gap-3">
                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Name</span>
                                </label>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="Your name"
                                    autofocus
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.name ? 'input-error' : ''"
                                />
                                <span class="text-xs text-error" x-show="errors.name" x-text="errors.name"></span>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Email</span>
                                </label>
                                <input
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="you@example.com"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.email ? 'input-error' : ''"
                                />
                                <span class="text-xs text-error" x-show="errors.email" x-text="errors.email"></span>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Password</span>
                                </label>
                                <input
                                    type="password"
                                    name="password"
                                    placeholder="Min. 8 characters"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.password ? 'input-error' : ''"
                                />
                                <span
                                    class="text-xs text-error"
                                    x-show="errors.password"
                                    x-text="errors.password"
                                ></span>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Confirm Password</span>
                                </label>
                                <input
                                    type="password"
                                    name="password_confirmation"
                                    placeholder="Repeat password"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.password_confirmation ? 'input-error' : ''"
                                />
                                <span
                                    class="text-xs text-error"
                                    x-show="errors.password_confirmation"
                                    x-text="errors.password_confirmation"
                                ></span>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Domain Controller --}}
                    <div x-show="step === 2" x-transition>
                        <div class="divider text-xs">Domain controller settings</div>
                        <div class="flex flex-col gap-3">
                            <div class="flex gap-3">
                                <div class="form-control flex-1 gap-1">
                                    <label class="label py-0">
                                        <span class="label-text text-xs font-medium">IP Address</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="ip_address"
                                        value="{{ old('ip_address') }}"
                                        placeholder="192.168.1.1"
                                        class="input-bordered input w-full input-sm"
                                        :class="errors.ip_address ? 'input-error' : ''"
                                        @input="ldapSuccess = false"
                                    />
                                    <span
                                        class="text-xs text-error"
                                        x-show="errors.ip_address"
                                        x-text="errors.ip_address"
                                    ></span>
                                </div>

                                <div class="form-control w-28 gap-1">
                                    <label class="label py-0">
                                        <span class="label-text text-xs font-medium">Port</span>
                                    </label>
                                    <input
                                        type="number"
                                        name="port"
                                        value="{{ old('port', 636) }}"
                                        class="input-bordered input w-full input-sm"
                                        :class="errors.port ? 'input-error' : ''"
                                        @input="ldapSuccess = false"
                                    />
                                    <span class="text-xs text-error" x-show="errors.port" x-text="errors.port"></span>
                                </div>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Domain Name</span>
                                </label>
                                <input
                                    type="text"
                                    name="domain_name"
                                    value="{{ old('domain_name') }}"
                                    placeholder="DC=example,DC=com"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.domain_name ? 'input-error' : ''"
                                    @input="ldapSuccess = false"
                                />
                                <span
                                    class="text-xs text-error"
                                    x-show="errors.domain_name"
                                    x-text="errors.domain_name"
                                ></span>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Username</span>
                                </label>
                                <input
                                    type="text"
                                    name="username"
                                    value="{{ old('username') }}"
                                    placeholder="administrator@domain.com"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.username ? 'input-error' : ''"
                                    @input="ldapSuccess = false"
                                />
                                <span
                                    class="text-xs text-error"
                                    x-show="errors.username"
                                    x-text="errors.username"
                                ></span>
                            </div>

                            <div class="form-control gap-1">
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Password</span>
                                </label>
                                <input
                                    type="password"
                                    name="ldap_password"
                                    placeholder="LDAP bind password"
                                    class="input-bordered input w-full input-sm"
                                    :class="errors.ldap_password ? 'input-error' : ''"
                                    @input="ldapSuccess = false"
                                />
                                <span
                                    class="text-xs text-error"
                                    x-show="errors.ldap_password"
                                    x-text="errors.ldap_password"
                                ></span>
                            </div>

                            {{-- Connection options --}}
                            <div class="flex flex-col gap-3 rounded-lg bg-base-200 p-3">
                                <p class="text-xs font-medium tracking-wide text-base-content/60 uppercase">
                                    Connection Options
                                </p>

                                <div class="flex flex-wrap gap-4">
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="use_tls"
                                            value="1"
                                            class="checkbox checkbox-sm"
                                            checked
                                            @change="
                                                ldapSuccess = false;
                                                if ($event.target.checked) {
                                                    document.querySelector('[name=use_starttls]').checked = false;
                                                    document.querySelector('[name=port]').value = 636;
                                                } else {
                                                    document.querySelector('[name=port]').value = 389;
                                                }
                                            "
                                        />
                                        <span class="label-text text-xs">Use LDAPS</span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="use_starttls"
                                            value="1"
                                            class="checkbox checkbox-sm"
                                            @change="
                                                ldapSuccess = false;
                                                if ($event.target.checked) {
                                                    document.querySelector('[name=use_tls]').checked = false;
                                                    document.querySelector('[name=port]').value = 389;
                                                }
                                            "
                                        />
                                        <span class="label-text text-xs">Use TLS (StartTLS)</span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="skip_certificate_verification"
                                            value="1"
                                            class="checkbox checkbox-sm checkbox-warning"
                                            @change="
                                                ldapSuccess = false;
                                                skipCert = $event.target.checked;
                                            "
                                        />
                                        <span class="label-text text-xs">Skip certificate verification</span>
                                    </label>
                                </div>

                                <div role="alert" class="alert alert-warning" x-show="skipCert">
                                    <x-heroicon-o-exclamation-triangle
                                        class="h-6 w-6 shrink-0 stroke-current"
                                        aria-hidden="true"
                                    />
                                    <span
                                        >Warning: Skipping certificate verification is not recommended for
                                        production.</span>
                                </div>
                            </div>

                            {{-- Test connection --}}
                            <button
                                type="button"
                                data-pest="setup-testldap"
                                @click="testLdap"
                                class="btn w-full btn-sm"
                                :class="ldapSuccess ? 'btn-success' : 'btn-outline'"
                                :disabled="ldapTesting"
                            >
                                <span x-show="ldapTesting" class="loading loading-xs loading-spinner"></span>
                                <span x-show="! ldapTesting && ! ldapSuccess">Test Connection</span>
                                <span data-pest="ldap-connected" x-show="! ldapTesting && ldapSuccess">✓ Connected</span>
                            </button>

                            {{-- Directory type --}}
                            <div class="form-control gap-1" x-show="ldapSuccess" x-transition>
                                <label class="label py-0">
                                    <span class="label-text text-xs font-medium">Directory Type</span>
                                    <span class="label-text-alt text-xs text-base-content/50">Auto-detected from server</span>
                                </label>
                                <select
                                    name="directory_type"
                                    class="select-bordered select w-full select-sm"
                                    x-model="directoryType"
                                    @change="ldapSuccess = false"
                                >
                                    <option value="openldap">OpenLDAP</option>
                                    <option value="activedirectory">Active Directory</option>
                                </select>
                                <span class="text-xs text-base-content/50">
                                    If the detected type looks wrong, change it and re-test.
                                </span>
                            </div>

                            <span class="text-xs text-error" x-show="errors.ldap_test" x-text="errors.ldap_test"></span>
                        </div>
                    </div>

                    {{-- Step 3: Confirm --}}
                    <div x-show="step === 3" x-transition>
                        <div class="divider text-xs">Review & confirm</div>
                        <div class="flex flex-col gap-2 rounded-lg bg-base-200 p-4 text-sm">
                            <p class="text-xs text-base-content/60">
                                Please review your details before submitting. You can go back to make changes.
                            </p>
                            <div class="divider my-1"></div>

                            <p class="text-xs font-medium tracking-wide text-base-content/50 uppercase">Admin User</p>
                            <p>
                                <span class="font-medium">Name:</span>
                                <span class="text-base-content/70" id="review-name"></span>
                            </p>
                            <p>
                                <span class="font-medium">Email:</span>
                                <span class="text-base-content/70" id="review-email"></span>
                            </p>

                            <div class="divider my-1"></div>

                            <p class="text-xs font-medium tracking-wide text-base-content/50 uppercase">
                                Domain Controller
                            </p>
                            <p>
                                <span class="font-medium">Domain:</span>
                                <span class="text-base-content/70" id="review-domain"></span>
                            </p>
                            <p>
                                <span class="font-medium">IP Address:</span>
                                <span class="text-base-content/70" id="review-ip"></span>
                            </p>
                            <p>
                                <span class="font-medium">Port:</span>
                                <span class="text-base-content/70" id="review-port"></span>
                            </p>
                            <p>
                                <span class="font-medium">Username:</span>
                                <span class="text-base-content/70" id="review-username"></span>
                            </p>
                            <p>
                                <span class="font-medium">Use LDAPS:</span>
                                <span class="text-base-content/70" id="review-tls"></span>
                            </p>
                            <p>
                                <span class="font-medium">Use StartTLS:</span>
                                <span class="text-base-content/70" id="review-starttls"></span>
                            </p>
                            <p>
                                <span class="font-medium">Skip Certificate Verification:</span>
                                <span class="text-base-content/70" id="review-skip-cert"></span>
                            </p>
                            <p>
                                <span class="font-medium">Directory Type:</span>
                                <span class="text-base-content/70" id="review-directory-type"></span>
                            </p>
                        </div>
                    </div>

                    {{-- Navigation --}}
                    <div class="mt-4 flex justify-between">
                        <button
                            type="button"
                            @click="prev"
                            data-pest="setup-back"
                            class="btn btn-ghost btn-sm"
                            x-show="step > 1"
                        >
                            ← Back
                        </button>

                        <button
                            type="button"
                            data-pest="setup-next"
                            @click="next"
                            class="btn btn-primary btn-sm"
                            x-show="step < totalSteps"
                        >
                            Next →
                        </button>

                        <button
                            type="submit"
                            data-pest="setup-complete"
                            class="btn btn-sm btn-success"
                            x-show="step === totalSteps"
                        >
                            Complete Setup ✓
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layout.boilerplate>
