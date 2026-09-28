<x-layout.layout>
    <x-slot name="sidebar">
        <x-layout.sidebar.sidebar-link>

        </x-layout.sidebar.sidebar-link>
    </x-slot>

    <div class="flex flex-row flex-wrap gap-6">
        <x-admin.users :users="$users" :domain="$domain" />
        <x-admin.rooms />
        <x-admin.settings :settings="$settings" />
    </div>
</x-layout.layout>
