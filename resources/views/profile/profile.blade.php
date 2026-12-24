<x-layout.layout>
    <div class="flex flex-row flex-wrap gap-6">
        <x-card>
            <x-slot name="header">Profile</x-slot>

            <div class="flex flex-col gap-6" x-data="{ editMode: false, permEdit: false, roomEdit: false }">
                <x-profile.overview :user="$user" :domain="$domain" />
                <x-profile.actions />
                <x-profile.edit :user="$user" />

                {{-- Keep room and role management controls out of non-admin profiles. --}}
                @if (auth()->user()->can('access admin'))
                    <x-profile.roles :user="$user" :roles="$roles" />
                    <x-profile.rooms :user="$user" :rooms="$rooms" />
                @endif
            </div>
        </x-card>

        {{-- Two-factor settings belong to the signed-in user, not an admin editing someone else's profile. --}}
        @if (auth()->user()->is($user))
            <x-card>
                <x-slot name="header">Two-Factor authentication</x-slot>

                <div class="flex flex-col gap-6">
                    <x-profile.twofa :user="$user" />
                </div>
            </x-card>
        @endif
    </div>
</x-layout.layout>
