@props (["field", "prefix" => "settings"])

@php
    $name = "{$prefix}[{$field->key}]";
    $id = "{$prefix}-{$field->key}";
    $errorKey = "{$prefix}.{$field->key}";
    $value = old($errorKey, $field->value);
    $scalar = is_scalar($value) ? (string) $value : "";
    $error = $errors->first($errorKey) ?: $errors->first("{$errorKey}.*");
@endphp

<div class="flex flex-col gap-1">
    @if ($field->mode !== "toggle")
        <label class="label flex items-center gap-2 py-0" for="{{ $id }}">
            <span class="label-text text-xs font-medium">{{ $field->label }}</span>

            @if ($field->mode === "combobox")
                <span class="badge badge-outline h-4 min-h-0 px-1.5 text-[10px] uppercase opacity-70"> Allows custom input </span>
            @endif
        </label>
    @endif

    @switch ($field->mode)
        @case ('toggle')
            <input type="hidden" name="{{ $name }}" value="{{ $field->toggleValue(false) }}" />
            <label class="flex cursor-pointer items-center gap-2">
                <input
                    type="checkbox"
                    id="{{ $id }}"
                    name="{{ $name }}"
                    value="{{ $field->toggleValue(true) }}"
                    class="checkbox checkbox-sm"
                    @checked (filter_var($value, FILTER_VALIDATE_BOOLEAN)) />
                <span class="label-text text-xs">{{ $field->label }}</span>
            </label>
            @break
        @case ('checkboxes')
            @php $selected = array_map("strval", is_array($value) ? $value : []); @endphp
            <input type="hidden" name="{{ $name }}" value="" />

            <div id="{{ $id }}" class="flex flex-col gap-2">
                @foreach ($field->options as $optValue => $optLabel)
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="checkbox" name="{{ $name }}[]" value="{{ $optValue }}" class="checkbox checkbox-sm" @checked (in_array((string) $optValue, $selected, true)) />
                        <span class="label-text text-xs">{{ $optLabel }}</span>
                    </label>
                @endforeach
            </div>
            @break
        @case ('select')
            <select id="{{ $id }}" name="{{ $name }}" @class (["select select-sm w-full", "select-error" => $error])>
                @if ($scalar === "")
                    <option value="" selected>Select…</option>
                @elseif (!array_key_exists($scalar, $field->options))
                    <option value="{{ $scalar }}" selected disabled>{{ $scalar }} (not a valid entry)</option>
                @endif

                @foreach ($field->options as $optValue => $optLabel)
                    <option value="{{ $optValue }}" @selected ((string) $optValue === $scalar)>{{ $optLabel }}</option>
                @endforeach
            </select>
            @break
        @case ('combobox')
            <div
                class="relative"
                x-data="{
                    value: @js($scalar),
                    query: '',
                    options: @js($field->optionItems()),
                    open: false,

                    get filtered() {
                        if (!this.query) return this.options;

                        return this.options.filter(option =>
                            option.label.toLowerCase().includes(this.query.toLowerCase()) ||
                            option.value.toLowerCase().includes(this.query.toLowerCase())
                        );
                    },

                    select(option) {
                        this.value = option.value;
                        this.query = '';
                        this.open = false;
                    }
                }"
                @click.outside="open = false"
                @keydown.escape="open = false"
                @keydown.arrow-down.prevent="open = true">
                <div class="relative">
                    <input
                        x-ref="combo"
                        type="text"
                        id="{{ $id }}"
                        name="{{ $name }}"
                        x-model="value"
                        @focus="
                            query = '';
                            open = true;
                        "
                        @input="
                            query = value;
                            open = true;
                        "
                        @class (["input input-sm w-full pr-10", "input-error" => $error])
                        placeholder="Select or enter a value..."
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-haspopup="listbox"
                        :aria-expanded="open" />

                    <button
                        type="button"
                        tabindex="-1"
                        aria-label="Toggle options"
                        class="text-base-content/50 hover:text-base-content absolute inset-y-0 right-0 flex items-center px-3"
                        @mousedown.prevent
                        @click="
                            $refs.combo.focus();
                            open = !open;
                            query = '';
                        ">
                        <icon name="chevron-down" size="sm" class="transition-transform" x-bind:class="{ 'rotate-180': open }" />
                    </button>
                </div>

                <ul
                    x-cloak
                    x-show="open"
                    x-transition.origin.top
                    class="rounded-box border-base-300 bg-base-100 absolute z-50 mt-1 max-h-48 w-full overflow-y-auto border py-1 shadow-lg"
                    role="listbox">
                    <template x-if="filtered.length === 0">
                        <li class="text-base-content/50 px-3 py-2 text-sm">No matching options</li>
                    </template>

                    <template x-for="(option, index) in filtered" :key="option.value">
                        <li>
                            <button
                                type="button"
                                role="option"
                                class="border-base-200 hover:bg-base-200 focus:bg-base-200 w-full border-b px-3 py-2 text-left text-sm last:border-b-0 focus:outline-none"
                                @mousedown.prevent
                                @click="select(option)"
                                x-text="option.label"></button>
                        </li>
                    </template>
                </ul>
            </div>
            @break
        @default
            <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $scalar }}" @class (["input input-sm w-full", "input-error" => $error]) />
    @endswitch

    @if ($field->options && $field->mode !== "toggle")
        <p class="text-base-content/50 text-[10px] leading-tight">
            {{ $field->mode === "combobox" ? "Suggested entries:" : "Valid entries:" }} {{ implode(", ", array_values($field->options)) }}
        </p>
    @endif

    @if ($field->description)
        <p class="text-base-content/60 text-xs">{{ $field->description }}</p>
    @endif

    @if ($error)
        <span class="text-error text-xs">{{ $error }}</span>
    @endif
</div>
