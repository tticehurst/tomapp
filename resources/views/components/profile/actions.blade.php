{{-- Actions --}}
<div class="flex flex-wrap gap-2">
    @if (auth()->user() === $user)
        <button class="btn btn-primary btn-sm" x-on:click="editMode = !editMode">
            <x-heroicon-o-pencil-square class="h-4 w-4" aria-hidden="true" />
            Edit Profile
        </button>
    @endif

    @if (auth()->user()->can("settings:users"))
        <button class="btn btn-primary btn-sm" x-on:click="permEdit = !permEdit">
            <x-heroicon-o-key class="h-4 w-4" aria-hidden="true" />
            Edit Roles
        </button>
        {{-- @if ($user->ldap) --}}
        <button class="btn btn-primary btn-sm" x-on:click="roomEdit = !roomEdit">
            <x-heroicon-o-home class="h-4 w-4" aria-hidden="true" />
            Edit Rooms
        </button>
        {{-- @endif --}}
    @endif
</div>
