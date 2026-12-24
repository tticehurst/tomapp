{{-- Edit Form (Alpine toggled) --}}
<div class="flex flex-col gap-4">
    <div
        x-show="editMode"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="card bg-base-200"
    >
        <div class="card-body p-6">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-lg font-bold">Edit Profile</h3>
                @if ($user->ldap)
                    <div class="badge gap-2 badge-ghost italic opacity-70">
                        <x-heroicon-o-lock-closed class="h-3 w-3" aria-hidden="true" />
                        Managed by LDAP
                    </div>
                @endif
            </div>

            <form
                method="POST"
                action="{{ route('profile.update', $user) }}"
                x-data="{ submitting: false }"
                x-on:submit="submitting = true"
            >
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    {{-- LDAP owns identity fields; only the profile icon remains editable for directory accounts. --}}
                    {{-- Name Field --}}
                    <div class="form-control w-full">
                        <label class="label pt-0">
                            <span class="label-text font-semibold">Full Name</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            value="{{ $user->ldap ? $user->name : old('name', $user->name) }}"
                            @class([
                                'input input-bordered w-full focus:input-primary transition-all',
                                'input-error' => ! $user->ldap && $errors->has('name'),
                                'bg-base-200 cursor-not-allowed opacity-70' => $user->ldap,
                            ])
                            @disabled($user->ldap)
                            @required(! $user->ldap)
                        />
                        @error('name')
                            <label class="label"><span class="label-text-alt font-medium text-error">{{ $message }}</span></label>
                        @enderror
                    </div>

                    {{-- Email Field --}}
                    <div class="form-control w-full">
                        <label class="label pt-0">
                            <span class="label-text font-semibold">Email Address</span>
                        </label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            @class([
                                'input input-bordered w-full focus:input-primary transition-all',
                                'input-error' => ! $user->ldap && $errors->has('email'),
                                'bg-base-200 cursor-not-allowed opacity-70' => $user->ldap,
                            ])
                            @disabled($user->ldap)
                            @required(! $user->ldap)
                        />
                        @error('email')
                            <label class="label"><span class="label-text-alt font-medium text-error">{{ $message }}</span></label>
                        @enderror
                    </div>

                    {{-- Password Field (Only for self-edit) --}}
                    @if ($user->id === Auth::id() && ! $user->ldap)
                        <div class="form-control w-full">
                            <label class="label pt-0">
                                <span class="label-text font-semibold">Update Password</span>
                            </label>
                            <input
                                type="password"
                                name="password"
                                class="input input-bordered w-full focus:input-primary transition-all @error('password') input-error @enderror"
                                placeholder="••••••••"
                            />
                            <label class="label">
                                <span class="label-text-alt opacity-60">Leave blank to keep current password</span>
                            </label>
                        </div>
                    @endif

                    {{-- Profile Icon URL --}}
                    <div class="form-control w-full">
                        <label class="label pt-0">
                            <span class="label-text font-semibold">Profile Icon URL</span>
                        </label>
                        <div class="join w-full">
                            <input
                                type="text"
                                name="profile_icon"
                                value="{{ old('profile_icon', $user->profile_icon) }}"
                                class="input input-bordered join-item w-full focus:input-primary transition-all @error('profile_icon') input-error @enderror"
                                placeholder="https://example.com/avatar.png"
                            />
                        </div>
                        @error('profile_icon')
                            <label class="label"><span class="label-text-alt font-medium text-error">{{ $message }}</span></label>
                        @enderror
                    </div>
                </div>

                <div class="divider my-6"></div>

                {{-- Action Buttons --}}
                <div class="card-actions justify-end gap-3">
                    <button type="submit" class="btn px-8 btn-primary" x-bind:disabled="submitting">
                        <span x-show="submitting" class="loading loading-xs loading-spinner"></span>
                        <span x-show="! submitting">Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
