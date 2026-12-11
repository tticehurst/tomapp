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
            <form method="POST" action="{{ route('admin.user.roles', $user) }}" x-data="{ submittingP: false }"
                x-on:submit="submittingP = true">
                @csrf
                @method('PATCH')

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
                                <input type="checkbox" class="checkbox" name="roles[]" value="{{ $role['id'] }}"
                                    {{ $user->roles->contains('id', $role['id']) ? 'checked' : '' }}
                                    {{ $user->id === 1 && $role['name'] === 'admin' ? 'disabled' : '' }} />
                            </div>

                            @error('permissions')
                                <label class="label">
                                    <span class="label-text-alt text-error font-medium">{{ $message }}</span>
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
