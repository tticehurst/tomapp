<x-layout.layout>
    <x-card>
        <x-slot name="header">Profile</x-slot>

        <div class="flex flex-col gap-6" x-data="{ editMode: false, copied: false, permEdit: false, roomEdit: false }">

            {{-- Avatar & Basic Info --}}
            <div class="flex items-center gap-4">
                <div class="avatar">
                    <div class="w-16 h-16 ring ring-primary ring-offset-base-100 ring-offset-2">
                        <img src="{{ $user->profile_icon }}" alt="Avatar of {{ $user->name }}">
                    </div>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-base-content">
                        {{ $user->name }}{{ $user->ldap ? '@' . $domain : '' }}
                    </h2>
                    <x-copy-text-tooltip text="{{ $user->name }}"></x-copy-text-tooltip>
                    <div class="flex items-center gap-2 mt-1">
                        @if ($user->email_verified_at)
                            <span class="badge badge-success badge-sm gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Verified
                            </span>
                        @else
                            <span class="badge badge-warning badge-sm">Unverified</span>
                        @endif

                        @if ($user->ldap)
                            <span class="badge badge-info badge-sm">LDAP</span>
                        @endif


                    </div>
                    <div class="flex items-center gap-2 mt-1">
                        @foreach ($user->getRoleNames() as $role)
                            <span class="badge badge-sm badge-outline">{{ $role }}</span>
                        @endforeach
                    </div>

                </div>
            </div>

            <div class="divider my-0"></div>

            {{-- Details Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Last Login</span>
                    <span class="text-sm text-base-content">
                        {{ $user->logged_in_at ? $user->logged_in_at->diffForHumans() : '—' }}
                    </span>
                </div>

                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Member
                        Since</span>
                    <span class="text-sm text-base-content">
                        {{ $user->created_at->format('d M Y') }}
                    </span>
                </div>

                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Last
                        Updated</span>
                    <span class="text-sm text-base-content">
                        {{ $user->updated_at->format('d M Y, H:i') }}
                    </span>
                </div>

                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Updated By</span>
                    <span class="text-sm text-base-content">
                        {{ $user->updatedBy->name ?? '—' }}
                    </span>
                </div>

            </div>

            <div class="divider my-0"></div>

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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 7a4 4 0 11-8 0 4 4 0 018 0zM11 11v7a2 2 0 002 2h1M11 15h2M11 18h2" />
                        </svg>
                        Edit Roles
                    </button>
                    @if ($user->ldap)
                        <button class="btn btn-primary btn-sm" x-on:click="roomEdit = !roomEdit">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25">
                                </path>
                            </svg>
                            Edit Rooms
                        </button>
                    @endif
                @endif

            </div>

            {{-- Edit Form (Alpine toggled) --}}
            <div class="flex flex-col gap-4">
                <div x-show="editMode" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    class="card bg-base-200">

                    <div class="card-body p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold flex items-center gap-2">
                                Edit Profile
                            </h3>
                            @if ($user->ldap)
                                <div class="badge badge-ghost gap-2 italic opacity-70">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    Managed by LDAP
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('profile.update', $user) }}" x-data="{ submitting: false }"
                            x-on:submit="submitting = true">
                            @csrf
                            @method('PATCH')

                            <input type="hidden" value="{{ $user->ldap }}" name="ldap">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                                {{-- Name Field --}}
                                <div class="form-control w-full">
                                    <label class="label pt-0">
                                        <span class="label-text font-semibold">Full Name</span>
                                    </label>
                                    <input type="text" name="name"
                                        value="{{ $user->ldap ? $user->name : old('name', $user->name) }}"
                                        @class([
                                            'input input-bordered w-full focus:input-primary transition-all',
                                            'input-error' => !$user->ldap && $errors->has('name'),
                                            'bg-base-200 cursor-not-allowed opacity-70' => $user->ldap,
                                        ]) @disabled($user->ldap) @required(!$user->ldap) />
                                    @error('name')
                                        <label class="label"><span
                                                class="label-text-alt text-error font-medium">{{ $message }}</span></label>
                                    @enderror
                                </div>

                                {{-- Email Field --}}
                                <div class="form-control w-full">
                                    <label class="label pt-0">
                                        <span class="label-text font-semibold">Email Address</span>
                                    </label>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                        @class([
                                            'input input-bordered w-full focus:input-primary transition-all',
                                            'input-error' => !$user->ldap && $errors->has('email'),
                                            'bg-base-200 cursor-not-allowed opacity-70' => $user->ldap,
                                        ]) @disabled($user->ldap) @required(!$user->ldap) />
                                    @error('email')
                                        <label class="label"><span
                                                class="label-text-alt text-error font-medium">{{ $message }}</span></label>
                                    @enderror
                                </div>

                                {{-- Password Field (Only for self-edit) --}}
                                @if ($user->id === Auth::id() && !$user->ldap)
                                    <div class="form-control w-full">
                                        <label class="label pt-0">
                                            <span class="label-text font-semibold">Update Password</span>
                                        </label>
                                        <input type="password" name="password"
                                            class="input input-bordered w-full focus:input-primary transition-all @error('password') input-error @enderror"
                                            placeholder="••••••••" />
                                        <label class="label">
                                            <span class="label-text-alt opacity-60">Leave blank to keep current
                                                password</span>
                                        </label>
                                    </div>
                                @endif

                                {{-- Profile Icon URL --}}
                                <div class="form-control w-full">
                                    <label class="label pt-0">
                                        <span class="label-text font-semibold">Profile Icon URL</span>
                                    </label>
                                    <div class="join w-full">
                                        <input type="text" name="profile_icon"
                                            value="{{ old('profile_icon', $user->profile_icon) }}"
                                            class="input input-bordered join-item w-full focus:input-primary transition-all @error('profile_icon') input-error @enderror"
                                            placeholder="https://example.com/avatar.png" />
                                    </div>
                                    @error('profile_icon')
                                        <label class="label"><span
                                                class="label-text-alt text-error font-medium">{{ $message }}</span></label>
                                    @enderror
                                </div>
                            </div>

                            <div class="divider my-6"></div>

                            {{-- Action Buttons --}}
                            <div class="card-actions justify-end gap-3">

                                <button type="submit" class="btn btn-primary px-8" x-bind:disabled="submitting">
                                    <span x-show="submitting" class="loading loading-spinner loading-xs"></span>
                                    <span x-show="!submitting">Save Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @if (auth()->user()->can('access admin'))
                <div class="flex flex-col gap-4">
                    <div x-show="permEdit" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        class="card bg-base-200">

                        <div class="card-body p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-bold flex items-center gap-2">
                                    Edit Roles
                                </h3>
                            </div>
                            <form method="POST" action="{{ route('admin.user.roles', $user) }}"
                                x-data="{ submittingP: false }" x-on:submit="submittingP = true">
                                @csrf
                                @method('PATCH')

                                <input type="hidden" value="{{ $user->ldap }}" name="ldap">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    @foreach ($roles as $role)
                                        <div class="form-control w-full">
                                            <label class="label pt-0">
                                                <span class="label-text font-semibold">
                                                    {{ ucfirst($role['name']) }}
                                                </span>
                                            </label>

                                            <div class="tooltip"
                                                data-tip="{{ $user->id === 1 && $role['name'] === 'admin' ? 'Primary admin role can not be removed' : '' }}">
                                                <input type="checkbox" class="checkbox" name="roles[]"
                                                    value="{{ $role['id'] }}"
                                                    {{ $user->roles->contains('id', $role['id']) ? 'checked' : '' }}
                                                    {{ $user->id === 1 && $role['name'] === 'admin' ? 'disabled' : '' }} />
                                            </div>


                                            @error('permissions')
                                                <label class="label">
                                                    <span
                                                        class="label-text-alt text-error font-medium">{{ $message }}</span>
                                                </label>
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>

                                <div class="divider my-6"></div>

                                <div class="card-actions justify-end gap-3">

                                    <button type="submit" class="btn btn-primary px-8" x-bind:disabled="submittingP">
                                        <span x-show="submittingP" class="loading loading-spinner loading-xs"></span>
                                        <span x-show="!submittingP">Save Changes</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @if ($user->ldap)

                    <div x-show="roomEdit" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        class="card bg-base-200">

                        <div class="card-body p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-bold flex items-center gap-2">
                                    Edit Rooms
                                </h3>
                            </div>

                            <form method="POST" x-data="{ submittingR: false }"
                                action="{{ route('admin.user.rooms', $user) }}" x-on:submit="submittingR = true">
                                @csrf
                                @method('PATCH')

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    @foreach ($rooms as $room)
                                        <div class="form-control w-full">
                                            <label class="label pt-0">
                                                <span class="label-text font-semibold">{{ $room->room_name }}</span>
                                            </label>

                                            <input class="checkbox" type="checkbox" name="rooms[]"
                                                value="{{ $room->id }}"
                                                {{ $user->managedRooms->contains($room) ? 'checked' : '' }} />

                                            @error('rooms')
                                                <label class="label">
                                                    <span class="label-text-alt text-error font-medium">
                                                        {{ $message }}
                                                    </span>
                                                </label>
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>

                                <div class="divider my-6"></div>

                                {{-- Action Buttons --}}
                                <div class="card-actions justify-end gap-3">

                                    <button type="submit" class="btn btn-primary px-8" x-bind:disabled="submittingR">
                                        <span x-show="submittingR" class="loading loading-spinner loading-xs"></span>
                                        <span x-show="!submittingR">Save Changes</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
    </x-card>
</x-layout.layout>
