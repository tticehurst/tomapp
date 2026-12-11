<x-layout.layout>
    <div class="flex flex-row gap-6 flex-wrap">
        <x-card>
            <x-slot name="header">Profile</x-slot>

            <div class="flex flex-col gap-6" x-data="{ editMode: false, permEdit: false, roomEdit: false }">
                <x-profile.overview :user="$user" :domain="$domain" />
                <x-profile.actions />
                <x-profile.edit :user="$user" />

                @if (auth()->user()->can('access admin'))
                    <x-profile.roles :user="$user" :roles="$roles" />
                    <x-profile.rooms :user="$user" :rooms="$rooms" />
                @endif
            </div>
        </x-card>

        <x-card>
            <x-slot name="header">Two-Factor authentication</x-slot>

            <div class="flex flex-col gap-6">
                <h1>abcd</h1>
            </div>
        </x-card>
    </div>
</x-layout.layout>
