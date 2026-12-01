<x-layout.layout>
    <x-slot name="sidebar">
        <x-layout.sidebar.sidebar-link>

        </x-layout.sidebar.sidebar-link>
    </x-slot>

    <div class="flex flex-row flex-wrap gap-2">
        <x-admin.users :users="$users" :domain="$domain" :permissions="$permissions" />
        <x-admin.rooms :rooms="$rooms" :computerCounts="$roomComputerCounts" :managerOptions="$managerOptions" />
        <x-admin.settings :settings="$settings" />
        <x-admin.ldap :ldapSettings="$ldapSettings" />
        <x-admin.foghorn :foghorn="$foghorn" />
    </div>
</x-layout.layout>
