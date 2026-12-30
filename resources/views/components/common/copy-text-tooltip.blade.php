@props(['text'])

<div class="mt-1 flex items-center gap-2" x-data="{ copied: false }">
    <span class="text-sm text-base-content/60">{{ $text }}</span>
    <button
        class="btn btn-ghost btn-xs"
        title="Copy email"
        x-on:click="
                                navigator.clipboard.writeText('{{ $text }}');
                                copied = true;
                                setTimeout(() => copied = false, 2000);
                            "
    >
        <span x-show="! copied">
            <x-heroicon-o-clipboard-document class="h-3.5 w-3.5" aria-hidden="true" />
        </span>
        <span x-show="copied" class="text-xs font-medium text-success">Copied!</span>
    </button>
</div>
