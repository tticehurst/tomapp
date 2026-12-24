<x-card.card>
    <x-slot name="header">LDAP settings</x-slot>

    <div class="divider m-0"></div>
    <form
        method="POST"
        action="{{ route('admin.ldap.update') }}"
        class="flex flex-col gap-3"
        x-data="{
            useTls: @js((bool) old('use_tls', $ldapSettings->use_tls)),
            useStarttls: @js((bool) old('use_starttls', $ldapSettings->use_starttls)),
            transportError: '',
            ldapTesting: false,
            ldapTestPassed: false,
            ldapTestMessage: '',
            portTouched: false,
            setTransportPort(port) {
                if (! this.portTouched) this.$refs.port.value = port;
            },
            invalidateLdapTest() {
                // Any edited connection input makes a previous successful test stale.
                this.ldapTestPassed = false;
                this.ldapTestMessage = '';
            },
            async testLdap(form) {
                this.ldapTesting = true;
                this.ldapTestPassed = false;
                this.ldapTestMessage = '';

                const body = new FormData(form);
                body.delete('_method');
                try {
                    const response = await fetch('{{ route('setup.test-ldap') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body,
                    });
                    const data = await response.json();
                    this.ldapTestPassed = response.ok && data.success;
                    const directoryType = data.directory_type === 'activedirectory'
                        ? 'Active Directory'
                        : 'OpenLDAP';
                    this.ldapTestMessage = this.ldapTestPassed
                        ? `${data.message} Detected: ${directoryType}.`
                        : data.message;
                } catch {
                    this.ldapTestPassed = false;
                    this.ldapTestMessage = 'Could not test the LDAP connection. Please try again.';
                } finally {
                    this.ldapTesting = false;
                }
            },
        }"
        x-init="if (useTls) useStarttls = false;"
        @submit.prevent="
            if (! useTls && ! useStarttls) {
                transportError = 'Select either LDAPS or StartTLS.';
                return;
            }
            if (! ldapTestPassed) {
                ldapTestMessage = 'Test the LDAP connection before saving settings.';
                return;
            }
            $el.submit();
        "
    >
        @csrf
        @method('PATCH')

        <div class="flex gap-3">
            <div class="form-control flex-1 gap-1">
                <label class="label py-0" for="ldap-ip-address">
                    <span class="label-text text-xs font-medium">IP Address</span>
                </label>
                <input
                    id="ldap-ip-address"
                    type="text"
                    name="ip_address"
                    value="{{ old('ip_address', $ldapSettings->ip_address) }}"
                    @input="invalidateLdapTest()"
                    class="input input-bordered input-sm w-full @error('ip_address') input-error @enderror"
                />
                @error('ip_address')
                    <span class="text-xs text-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-control w-28 gap-1">
                <label class="label py-0" for="ldap-port">
                    <span class="label-text text-xs font-medium">Port</span>
                </label>
                <input
                    id="ldap-port"
                    type="number"
                    name="port"
                    value="{{ old('port', $ldapSettings->port) }}"
                    min="1"
                    max="65535"
                    x-ref="port"
                    @input="
                        portTouched = true;
                        invalidateLdapTest();
                    "
                    class="input input-bordered input-sm w-full @error('port') input-error @enderror"
                />
                @error('port')
                    <span class="text-xs text-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @foreach ([
            'domain_name' => 'Domain Name',
            'username' => 'Username',
        ] as $field => $label)
            <div class="form-control gap-1">
                <label class="label py-0" for="ldap-{{ $field }}">
                    <span class="label-text text-xs font-medium">{{ $label }}</span>
                </label>
                <input
                    id="ldap-{{ $field }}"
                    type="text"
                    name="{{ $field }}"
                    value="{{ old($field, $ldapSettings->{$field}) }}"
                    @input="invalidateLdapTest()"
                    class="input input-bordered input-sm w-full @error($field) input-error @enderror"
                />
                @error($field)
                    <span class="text-xs text-error">{{ $message }}</span>
                @enderror
            </div>
        @endforeach

        <div class="form-control gap-1">
            <label class="label py-0" for="ldap-password">
                <span class="label-text text-xs font-medium">Password</span>
            </label>
            <input
                id="ldap-password"
                type="password"
                name="ldap_password"
                placeholder="Leave blank to keep current password"
                @input="invalidateLdapTest()"
                class="input input-bordered input-sm w-full @error('ldap_password') input-error @enderror"
            />
            @error('ldap_password')
                <span class="text-xs text-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-2">
            @foreach ([
                'use_tls' => 'Use LDAPS',
                'use_starttls' => 'Use TLS (StartTLS)',
                'skip_certificate_verification' => 'Skip certificate verification',
            ] as $field => $label)
                <label class="flex cursor-pointer items-center gap-2">
                    {{-- Unchecked checkboxes are omitted by the browser; submit 0 unless its checkbox sends 1. --}}
                    @if ($field !== 'skip_certificate_verification')
                        <input
                            type="hidden"
                            name="{{ $field }}"
                            value="0"
                            x-bind:disabled="{{ $field === 'use_tls' ? 'useTls' : 'useStarttls' }}"
                        />
                    @endif
                    <input
                        type="checkbox"
                        name="{{ $field }}"
                        value="1"
                        class="checkbox checkbox-sm @if ($field === 'skip_certificate_verification') checkbox-warning @endif"
                        @if ($field === 'use_tls')
                            x-model="useTls"
                            @change="
                                invalidateLdapTest();
                                if (useTls) {
                                    useStarttls = false;
                                    setTransportPort(636);
                                }
                                transportError = '';
                            "
                        @elseif ($field === 'use_starttls')
                            x-model="useStarttls"
                            @change="
                                invalidateLdapTest();
                                if (useStarttls) {
                                    useTls = false;
                                    setTransportPort(389);
                                }
                                transportError = '';
                            "
                        @else
                            @change="invalidateLdapTest()"
                        @endif
                        @checked((int) old($field, $ldapSettings->{$field}) === 1)
                    />
                    <span class="label-text text-xs">{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <p class="text-xs text-error" x-show="transportError" x-text="transportError"></p>
        <button
            type="button"
            class="btn btn-outline btn-sm"
            data-pest="admin-ldap-test"
            @click="testLdap($el.closest('form'))"
            :disabled="ldapTesting"
        >
            <span x-show="ldapTesting" class="loading loading-xs loading-spinner"></span>
            <span x-show="! ldapTesting">Test Connection</span>
        </button>
        <p
            id="ldap-test-status"
            role="status"
            aria-live="polite"
            class="text-xs"
            :class="ldapTestPassed ? 'text-success' : 'text-error'"
            x-show="ldapTestMessage"
            x-text="ldapTestMessage"
        ></p>
        @error('use_tls')
            <p class="text-xs text-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn mt-1 btn-primary btn-sm">Save LDAP Settings</button>
    </form>
</x-card.card>
