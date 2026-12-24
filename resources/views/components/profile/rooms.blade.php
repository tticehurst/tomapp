<div
    x-show="roomEdit"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    class="card bg-base-200"
>
    <div class="card-body p-6">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="flex items-center gap-2 text-lg font-bold">Edit Rooms</h3>
        </div>

        <form
            method="POST"
            x-data="{ submittingR: false }"
            action="{{ route('admin.user.rooms', $user) }}"
            x-on:submit="submittingR = true"
        >
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- The controller rejects an empty selection so an accidental save cannot remove every room. --}}
                @foreach ($rooms as $room)
                    <div class="form-control w-full">
                        <label class="label pt-0">
                            <span class="label-text font-semibold">{{ $room->room_name }}</span>
                        </label>

                        <input
                            class="checkbox"
                            type="checkbox"
                            name="rooms[]"
                            value="{{ $room->id }}"
                            {{ $user->managedRooms()->where('rooms.id', $room->id)->exists() ? 'checked' : '' }}
                        />

                        @error('rooms')
                            <label class="label">
                                <span class="label-text-alt font-medium text-error"> {{ $message }} </span>
                            </label>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="divider my-6"></div>

            {{-- Action Buttons --}}
            <div class="card-actions justify-end gap-3">
                <button type="submit" class="btn px-8 btn-primary" x-bind:disabled="submittingR">
                    <span x-show="submittingR" class="loading loading-xs loading-spinner"></span>
                    <span x-show="! submittingR">Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>
