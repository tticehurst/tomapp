<x-card.card>
    <x-slot name="header">LDAP settings</x-slot>

    <div class="m-0 divider"></div>
    <form method="POST" action="{{ route('admin.ldap.update') }}" class="flex flex-col gap-3">
        @csrf
        @method('PATCH')

        <div class="flex gap-3">
            <div class="form-control gap-1 flex-1">
                <label class="label py-0" for="ldap-ip-address">
                    <span class="label-text text-xs font-medium">IP Address</span>
                </label>
                <input id="ldap-ip-address" type="text" name="ip_address"
                    value="{{ old('ip_address', $ldapSettings->ip_address) }}"
                    class="input input-bordered input-sm w-full @error('ip_address') input-error @enderror" />
                @error('ip_address')
                    <span class="text-error text-xs">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-control gap-1 w-28">
                <label class="label py-0" for="ldap-port">
                    <span class="label-text text-xs font-medium">Port</span>
                </label>
                <input id="ldap-port" type="number" name="port"
                    value="{{ old('port', $ldapSettings->port) }}" min="1" max="65535"
                    class="input input-bordered input-sm w-full @error('port') input-error @enderror" />
                @error('port')
                    <span class="text-error text-xs">{{ $message }}</span>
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
                <input id="ldap-{{ $field }}" type="text" name="{{ $field }}"
                    value="{{ old($field, $ldapSettings->{$field}) }}"
                    class="input input-bordered input-sm w-full @error($field) input-error @enderror" />
                @error($field)
                    <span class="text-error text-xs">{{ $message }}</span>
                @enderror
            </div>
        @endforeach

        <div class="form-control gap-1">
            <label class="label py-0" for="ldap-password">
                <span class="label-text text-xs font-medium">Password</span>
            </label>
            <input id="ldap-password" type="password" name="ldap_password"
                placeholder="Leave blank to keep current password"
                class="input input-bordered input-sm w-full @error('ldap_password') input-error @enderror" />
            @error('ldap_password')
                <span class="text-error text-xs">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-control gap-1">
            <label class="label py-0" for="ldap-directory-type">
                <span class="label-text text-xs font-medium">Directory Type</span>
            </label>
            <select id="ldap-directory-type" name="directory_type" class="select select-bordered select-sm w-full">
                @foreach (['activedirectory' => 'Active Directory', 'openldap' => 'OpenLDAP'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('directory_type', $ldapSettings->directory_type) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-2">
            @foreach ([
                'use_tls' => 'Use LDAPS',
                'use_starttls' => 'Use TLS (StartTLS)',
                'skip_certificate_verification' => 'Skip certificate verification',
            ] as $field => $label)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="{{ $field }}" value="0" />
                    <input type="checkbox" name="{{ $field }}" value="1"
                        class="checkbox checkbox-sm @if ($field === 'skip_certificate_verification') checkbox-warning @endif"
                        @checked((int) old($field, $ldapSettings->{$field}) === 1) />
                    <span class="label-text text-xs">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <button type="submit" class="btn btn-primary btn-sm mt-1">Save LDAP Settings</button>
    </form>

</x-card.card>
