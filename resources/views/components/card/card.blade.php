<div {{
    $attributes->merge([
        'class' => 'card min-w-0 self-start bg-base-100 shadow-sm border border-base-content/10 w-full max-w-2xl',
    ])
}}>
    <div class="ml-5 card-body">
        <h1 class="text-lg font-semibold text-base-content">{{ $header ?? '' }}</h1>

        {{ $slot }}
    </div>
</div>
