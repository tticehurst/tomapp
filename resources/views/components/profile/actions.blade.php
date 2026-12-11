{{-- Actions --}}
<div class="flex flex-wrap gap-2">
    <button class="btn btn-primary btn-sm" x-on:click="editMode = !editMode">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828A2 2 0 019 16H7v-2a2 2 0 01.586-1.414z" />
        </svg>
        Edit Profile
    </button>
    @if (auth()->user()->can('access admin'))
        <button class="btn btn-primary btn-sm" x-on:click="permEdit = !permEdit">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15 7a4 4 0 11-8 0 4 4 0 018 0zM11 11v7a2 2 0 002 2h1M11 15h2M11 18h2" />
            </svg>
            Edit Roles
        </button>
        {{-- @if ($user->ldap) --}}
        <button class="btn btn-primary btn-sm" x-on:click="roomEdit = !roomEdit">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25">
                </path>
            </svg>
            Edit Rooms
        </button>
        {{-- @endif --}}
    @endif
</div>
