@props(['rooms', 'canSendToEveryone'])

{{-- "Who gets it": chosen rooms, or (with alerts:everyone) every computer. --}}
<fieldset class="flex flex-col gap-2" x-data="{ audience: @js(old('audience', 'rooms')) }">
    <legend class="text-xs font-medium mb-1">Who gets it</legend>

    @if ($canSendToEveryone)
        <div class="join">
            <label class="join-item btn btn-sm" :class="audience === 'rooms' && 'btn-active btn-primary'">
                <input type="radio" name="audience" value="rooms" class="hidden" x-model="audience" />
                Chosen rooms
            </label>
            <label class="join-item btn btn-sm" :class="audience === 'everyone' && 'btn-active btn-error'">
                <input type="radio" name="audience" value="everyone" class="hidden" x-model="audience" />
                Every computer
            </label>
        </div>
    @else
        <input type="hidden" name="audience" value="rooms" />
    @endif

    <div x-show="audience === 'rooms'"
        class="flex flex-col gap-1 max-h-64 overflow-y-auto rounded-box border border-base-content/10 p-2">
        @forelse ($rooms as $room)
            <label class="label cursor-pointer justify-start gap-2 py-0.5">
                <input type="checkbox" name="rooms[]" value="{{ $room->id }}" class="checkbox checkbox-sm"
                    @checked(in_array($room->id, array_map('intval', (array) old('rooms', [])), true)) />
                <span class="label-text">{{ $room->room_name }}</span>
                @if (filled($room->room_description))
                    <span class="text-xs text-base-content/50 truncate">{{ $room->room_description }}</span>
                @endif
            </label>
        @empty
            <span class="text-sm text-base-content/60">No rooms to choose from.</span>
        @endforelse
    </div>

    @if ($canSendToEveryone)
        <p x-show="audience === 'everyone'" x-cloak class="text-xs text-error">
            Every computer running Foghorn gets this.
        </p>
    @endif
</fieldset>
