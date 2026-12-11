@props(['options' => null])

{{--
    The fields of a Foghorn alert, shared by every page that sends one.
    $options (from FoghornAlertService::formOptions) brings Foghorn's templates,
    sounds and icons; without it the basic fields still work.
--}}
@php
    $options ??= ['templates' => [], 'sounds' => [], 'icons' => []];
    $icons = $options['icons'] ?: ['info', 'warning', 'alarm', 'fire', 'lock', 'bell', 'calendar', 'wrench', 'megaphone', 'clock', 'check', 'heart', 'star', 'weather', 'wifi', 'eyes'];
    $templates = collect($options['templates'])->map(fn ($t) => ['id' => $t['id'] ?? '', 'name' => $t['name'] ?? '', 'spec' => $t['spec'] ?? []])->values();
    $responses = array_pad(array_slice((array) old('responses', []), 0, 4), 4, '');
@endphp

<div class="flex flex-col gap-3" x-data="{
    templates: @js($templates),
    useTemplate(id) {
        const t = this.templates.find(t => t.id === id);
        if (!t) return;
        const s = t.spec, form = this.$root;
        const set = (name, value) => { const el = form.querySelector(`[name='${name}']`); if (el) el.value = value ?? ''; };
        const tick = (name, on) => { const el = form.querySelector(`input[type=checkbox][name='${name}']`); if (el) el.checked = !!on; };
        set('title', s.title); set('message', s.message); set('level', s.level || 'info'); set('display', s.display || 'corner');
        tick('require_ack', s.require_ack); tick('sound', s.sound); tick('sound_loop', s.sound_loop);
        set('icon', s.icon); set('link', s.link); set('display_seconds', s.display_seconds || '');
        set('label', s.label); set('accent', s.accent); set('dismiss_label', s.dismiss_label); set('sound_id', s.sound_id);
        (s.responses || []).concat(['', '', '', '']).slice(0, 4).forEach((r, i) => set(`responses[${i}]`, r));
        if (s.icon || s.link || s.display_seconds || s.label || s.accent || s.dismiss_label || s.sound_id || (s.responses || []).length) {
            this.$refs.more.open = true;
        }
    },
}">
    @if ($templates->isNotEmpty())
        <div class="form-control gap-1">
            <label class="label py-0" for="foghorn-template">
                <span class="label-text text-xs font-medium">Start from a Foghorn template</span>
            </label>
            <select id="foghorn-template" class="select select-bordered select-sm" @change="useTemplate($event.target.value)">
                <option value="">Choose…</option>
                @foreach ($templates as $template)
                    <option value="{{ $template['id'] }}">{{ $template['name'] }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="form-control gap-1">
        <label class="label py-0" for="foghorn-title">
            <span class="label-text text-xs font-medium">Title</span>
        </label>
        <input id="foghorn-title" type="text" name="title" maxlength="120" required value="{{ old('title') }}"
            placeholder="Eyes to the front, please"
            class="input input-bordered input-sm w-full @error('title') input-error @enderror" />
    </div>

    <div class="form-control gap-1">
        <label class="label py-0" for="foghorn-message">
            <span class="label-text text-xs font-medium">Message (optional)</span>
        </label>
        <textarea id="foghorn-message" name="message" rows="3" maxlength="2000"
            class="textarea textarea-bordered textarea-sm w-full">{{ old('message') }}</textarea>
    </div>

    <div class="flex flex-wrap gap-3">
        <div class="form-control gap-1">
            <label class="label py-0" for="foghorn-level">
                <span class="label-text text-xs font-medium">How serious</span>
            </label>
            <select id="foghorn-level" name="level" class="select select-bordered select-sm">
                @foreach (['info' => 'Notice', 'warning' => 'Warning', 'critical' => 'Urgent'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('level', 'info') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-control gap-1">
            <label class="label py-0" for="foghorn-display">
                <span class="label-text text-xs font-medium">Where it appears</span>
            </label>
            <select id="foghorn-display" name="display" class="select select-bordered select-sm">
                @foreach (['corner' => 'Corner', 'center' => 'Centre', 'fullscreen' => 'Full screen'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('display', 'corner') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <label class="label cursor-pointer gap-2 self-end">
            <input type="hidden" name="require_ack" value="0" />
            <input type="checkbox" name="require_ack" value="1" class="checkbox checkbox-sm" @checked(old('require_ack')) />
            <span class="label-text text-xs">Must be acknowledged</span>
        </label>
        <label class="label cursor-pointer gap-2 self-end">
            <input type="hidden" name="sound" value="0" />
            <input type="checkbox" name="sound" value="1" class="checkbox checkbox-sm" @checked(old('sound')) />
            <span class="label-text text-xs">Play a sound</span>
        </label>
    </div>

    <details x-ref="more" class="collapse collapse-arrow bg-base-200/60 rounded-box" @if (old('icon') || old('link') || old('display_seconds') || old('label') || old('accent') || array_filter($responses)) open @endif>
        <summary class="collapse-title text-xs font-medium min-h-0 py-2">More options</summary>
        <div class="collapse-content flex flex-col gap-3">
            <div class="flex flex-wrap gap-3">
                <div class="form-control gap-1">
                    <label class="label py-0" for="foghorn-icon"><span class="label-text text-xs">Icon</span></label>
                    <select id="foghorn-icon" name="icon" class="select select-bordered select-sm">
                        <option value="">None</option>
                        @foreach ($icons as $icon)
                            <option value="{{ $icon }}" @selected(old('icon') === $icon)>{{ ucfirst($icon) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-control gap-1 w-36">
                    <label class="label py-0" for="foghorn-display-seconds"><span class="label-text text-xs">Close itself after (s)</span></label>
                    <input id="foghorn-display-seconds" type="number" name="display_seconds" min="0" max="86400"
                        value="{{ old('display_seconds') }}" placeholder="Stays open"
                        class="input input-bordered input-sm w-full" />
                </div>
                <div class="form-control gap-1 w-40">
                    <label class="label py-0" for="foghorn-expires"><span class="label-text text-xs">Keep delivering for (min)</span></label>
                    <input id="foghorn-expires" type="number" name="expires_minutes" min="1" max="10080"
                        value="{{ old('expires_minutes') }}" placeholder="10"
                        class="input input-bordered input-sm w-full" />
                </div>
            </div>

            <div class="form-control gap-1">
                <label class="label py-0" for="foghorn-link"><span class="label-text text-xs">Link button (optional)</span></label>
                <input id="foghorn-link" type="url" name="link" maxlength="500" value="{{ old('link') }}"
                    placeholder="https://…" class="input input-bordered input-sm w-full" />
            </div>

            <div class="form-control gap-1">
                <span class="label-text text-xs">Reply buttons (ask a question; people must pick one)</span>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($responses as $i => $response)
                        <input type="text" name="responses[{{ $i }}]" maxlength="30" value="{{ $response }}"
                            placeholder="{{ ['I\'m out safely', 'I need help', 'Yes', 'No'][$i] }}"
                            class="input input-bordered input-sm w-full" />
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap gap-3 items-end">
                <div class="form-control gap-1">
                    <label class="label py-0" for="foghorn-sound-id"><span class="label-text text-xs">Sound</span></label>
                    <select id="foghorn-sound-id" name="sound_id" class="select select-bordered select-sm">
                        <option value="">Windows alert sound</option>
                        @foreach ($options['sounds'] as $sound)
                            <option value="{{ $sound['id'] }}" @selected(old('sound_id') === ($sound['id'] ?? null))>{{ $sound['name'] ?? $sound['id'] }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="label cursor-pointer gap-2">
                    <input type="hidden" name="sound_loop" value="0" />
                    <input type="checkbox" name="sound_loop" value="1" class="checkbox checkbox-sm" @checked(old('sound_loop')) />
                    <span class="label-text text-xs">Keep playing until closed</span>
                </label>
            </div>

            <div class="flex flex-wrap gap-3">
                <div class="form-control gap-1 w-40">
                    <label class="label py-0" for="foghorn-label"><span class="label-text text-xs">Word in the band</span></label>
                    <input id="foghorn-label" type="text" name="label" maxlength="24" value="{{ old('label') }}"
                        placeholder="Room name" class="input input-bordered input-sm w-full" />
                </div>
                <div class="form-control gap-1">
                    <label class="label py-0" for="foghorn-accent"><span class="label-text text-xs">Colour</span></label>
                    <div class="flex items-center gap-2" x-data="{ on: @js((bool) old('accent')) }">
                        <input type="checkbox" class="checkbox checkbox-xs" x-model="on" title="Use a custom colour" />
                        <input id="foghorn-accent" type="color" :name="on ? 'accent' : ''" value="{{ old('accent', '#1d6fb8') }}"
                            class="h-8 w-12 rounded" :disabled="!on" />
                    </div>
                </div>
                <div class="form-control gap-1 w-40">
                    <label class="label py-0" for="foghorn-dismiss"><span class="label-text text-xs">Close button text</span></label>
                    <input id="foghorn-dismiss" type="text" name="dismiss_label" maxlength="30" value="{{ old('dismiss_label') }}"
                        placeholder="Dismiss" class="input input-bordered input-sm w-full" />
                </div>
            </div>
        </div>
    </details>
</div>
