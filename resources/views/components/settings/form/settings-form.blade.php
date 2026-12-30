@props ([
    "settings" => [],
    "action",
    "method" => "POST",
    "title" => null,
    "submitLabel" => "Save Settings",
    "fieldPrefix" => "settings"
])

@php
    $httpMethod = strtoupper($method);
    $spoofMethod = in_array($httpMethod, ["PUT", "PATCH", "DELETE"], true) ? $httpMethod : null;
    $fields = \App\Support\SettingField::collection($settings);
@endphp

<form action="{{ $action }}" method="{{ $spoofMethod ? 'POST' : $httpMethod }}" {{ $attributes->merge(["class" => "flex flex-col gap-3"]) }}>
    @csrf
    @if ($spoofMethod)
        @method ($spoofMethod)
    @endif

    @if ($title)
        <h2 class="border-base-300 border-b pb-4 text-lg font-semibold">{{ $title }}</h2>
    @endif

    @forelse ($fields as $field)
        <x-settings.form.settings-field :field="$field" :prefix="$fieldPrefix" />
    @empty
        <p class="text-base-content/60 text-xs">No settings in this section.</p>
    @endforelse

    @if ($fields)
        <button type="submit" class="btn btn-primary btn-sm mt-1">{{ $submitLabel }}</button>
    @endif
</form>
