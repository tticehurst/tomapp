@props(['text'])

<div x-data="{ copied: false }" class="tooltip tooltip-bottom before:text-xs"
    :data-tip="copied ? 'Copied!' : @js($text)">
    <p class="text-xs opacity-60 truncate cursor-pointer"
        @click="
            navigator.clipboard.writeText(@js($text));
            copied = true;
            setTimeout(() => copied = false, 1500)
        ">
        {{ $text }}
    </p>
</div>
