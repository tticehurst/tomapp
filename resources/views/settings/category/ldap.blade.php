<x-layout.layout>
    <div class="flex flex-row flex-wrap gap-3">
        <x-card>
            <x-slot name="header">
                {{ $category->name }}
            </x-slot>
            {{-- separator --}}
            <div class="border-base-content/15 my-2 mb-2 border-t"></div>
            <x-settings.ldap :$ldapSettings />
        </x-card>

        <x-card>
            <x-slot name="header">
                LDAP login settings
            </x-slot>
            {{-- separator --}}
            <div class="border-base-content/15 my-2 mb-2 border-t"></div>
            <x-settings.form.settings-form :settings="$category->settings" :action="route('settings.update')" method="PATCH" />
        </x-card>
    </div>
</x-layout.layout>
