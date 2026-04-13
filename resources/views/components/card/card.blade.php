<div
    {{ $attributes->merge([
        'class' => 'card bg-base-100 shadow-sm border border-base-content/10 w-full max-w-2xl',
    ]) }}>
    <div class="card-body ml-5">
        <h1 class="text-lg font-semibold text-base-content">{{ $header ?? '' }}</h1>

        {{ $slot }}
    </div>
</div>
