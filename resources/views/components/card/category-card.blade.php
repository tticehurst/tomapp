@props (["category", "href" => null])

@php ($tag = $href ? "a" : "div")

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{
        $attributes->class([
            "card aspect-square min-w-0 border border-base-content/10 bg-base-100 shadow-sm",
            "transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md focus-visible:outline-2 focus-visible:outline-primary" => $href
        ])
    }}>
    <div class="card-body items-center gap-2 p-3 text-center sm:p-4">
        <div class="flex flex-1 items-center justify-center">
            @svg ($category->icon, "h-auto w-20")
        </div>

        <h2 class="text-base-content w-full text-base font-semibold wrap-break-word sm:text-lg">{{ $category->name }}</h2>
    </div>
</{{ $tag }}>
