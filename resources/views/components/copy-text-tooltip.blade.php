@props(['text'])

<div class="flex items-center gap-2 mt-1" x-data="{ copied: false }">
    <span class="text-sm text-base-content/60">{{ $text }}</span>
    <button class="btn btn-ghost btn-xs" title="Copy email"
        x-on:click="
                                navigator.clipboard.writeText('{{ $text }}');
                                copied = true;
                                setTimeout(() => copied = false, 2000);
                            ">
        <span x-show="!copied">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
            </svg>
        </span>
        <span x-show="copied" class="text-success text-xs font-medium">Copied!</span>
    </button>
</div>
