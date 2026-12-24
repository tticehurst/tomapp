<div
    {{
        $attributes->merge([
            "class" => "card min-w-0 self-start bg-base-100 shadow-sm border border-base-content/10 w-full max-w-2xl"
        ])
    }}>
    <div class="card-body ml-5">
        <h1 class="text-base-content text-lg font-semibold">{{ $header ?? "" }}</h1>

        {{ $slot }}
    </div>
</div>
