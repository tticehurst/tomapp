<x-layout.layout>
    <div class="flex flex-row flex-wrap gap-6">
        <x-card>
            <x-slot name="header">
                Profile
            </x-slot>

            <div class="flex flex-col gap-6" x-data="{ editMode: false, permEdit: false, roomEdit: false }">
                <x-profile.overview :user="$user" :domain="$domain" />
                <x-profile.actions :user="$user" />
                @if (auth()->user() === $user)
                    <x-profile.edit :user="$user" />
                @endif

                @if (auth()->user()->can("settings:users"))
                    <x-profile.roles :user="$user" :roles="$roles" />
                    <x-profile.rooms :user="$user" :rooms="$rooms" />
                @endif
            </div>
        </x-card>

        @if (auth()->user()->is($user))
            <x-card>
                <x-slot name="header">
                    Two-Factor authentication
                </x-slot>

                <div class="flex flex-col gap-6">
                    <x-profile.twofa :user="$user" />
                </div>
            </x-card>
        @endif
    </div>
</x-layout.layout>
