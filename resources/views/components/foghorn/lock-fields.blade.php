{{-- The fields of a Foghorn screen lock, shared by every page that locks. --}}
<div class="flex flex-wrap items-end gap-3">
    <div class="form-control gap-1 flex-1 min-w-48">
        <label class="label py-0" for="foghorn-lock-message">
            <span class="label-text text-xs font-medium">Message on the locked screen</span>
        </label>
        <input id="foghorn-lock-message" type="text" name="lock_message" maxlength="500"
            value="{{ old('lock_message') }}" placeholder="Eyes to the front, please."
            class="input input-bordered input-sm w-full" />
    </div>
    <div class="form-control gap-1 w-28">
        <label class="label py-0" for="foghorn-lock-minutes">
            <span class="label-text text-xs font-medium">Minutes</span>
        </label>
        <input id="foghorn-lock-minutes" type="number" name="duration_minutes" min="1" max="480"
            value="{{ old('duration_minutes', 15) }}" class="input input-bordered input-sm w-full" />
    </div>
    <div class="form-control gap-1">
        <label class="label py-0" for="foghorn-lock-mode">
            <span class="label-text text-xs font-medium">Mode</span>
        </label>
        <select id="foghorn-lock-mode" name="mode" class="select select-bordered select-sm">
            <option value="blank" @selected(old('mode', 'blank') === 'blank')>Cover the screen</option>
            <option value="freeze" @selected(old('mode') === 'freeze')>Freeze input only</option>
        </select>
    </div>
</div>
