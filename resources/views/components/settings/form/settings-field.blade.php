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
        <label class="label py-0" for="{{ $id }}">
            <span class="label-text text-xs font-medium">{{ $field->label }}</span>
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
            {{-- Ensures the key is still submitted when nothing is ticked --}}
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
        @default
            <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $scalar }}" @class (["input input-sm w-full", "input-error" => $error]) />
    @endswitch

    @if ($field->options && $field->mode !== "toggle")
        <p class="text-base-content/60 text-xs">Valid entries: {{ implode(", ", $field->options) }}</p>
    @endif

    @if ($field->description)
        <p class="text-base-content/60 text-xs">{{ $field->description }}</p>
    @endif

    @if ($error)
        <span class="text-error text-xs">{{ $error }}</span>
    @endif
</div>
