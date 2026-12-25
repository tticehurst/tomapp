<x-layout.layout>
    <x-card>
        <x-slot name="header">
            {{ $category->name }}
        </x-slot>
        {{-- separator --}}
        <div class="border-base-content/15 my-2 mb-2 border-t"></div>
        <x-settings.ldap :$ldapSettings />
    </x-card>
</x-layout.layout>
