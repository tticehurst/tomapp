<x-layout.layout>
    <div class="flex flex-row flex-wrap gap-2">
        <x-admin.users :users="$users" :domain="$domain" :permissions="$permissions" />
        <x-admin.rooms />
        <x-admin.settings :settings="$settings" />
        <x-admin.ldap :ldapSettings="$ldapSettings" />
    </div>
</x-layout.layout>
