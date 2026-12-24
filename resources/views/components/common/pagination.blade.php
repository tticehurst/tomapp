@props(['paginator'])

@php
    // UrlWindow represents omitted page ranges as strings; page links arrive as page-to-URL maps.
    $elements = new \Illuminate\Pagination\UrlWindow($paginator)->get();
    $elements = array_filter([
        $elements['first'],
        is_array($elements['slider']) ? '...' : null,
        $elements['slider'],
        is_array($elements['last']) ? '...' : null,
        $elements['last'],
    ]);
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}" class="w-full">
        {{-- Mobile --}}
        <div class="flex justify-between sm:hidden">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <button class="btn btn-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    {!! __('pagination.previous') !!}
                </button>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="btn"
                    aria-label="{{ __('pagination.previous') }}"
                >
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="btn"
                    aria-label="{{ __('pagination.next') }}"
                >
                    {!! __('pagination.next') !!}
                </a>
            @else
                <button class="btn btn-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    {!! __('pagination.next') !!}
                </button>
            @endif
        </div>

        {{-- Desktop --}}
        <div class="hidden sm:flex sm:items-center sm:justify-between">
            {{-- Results info --}}
            <div class="text-sm opacity-70">
                {!! __('Showing') !!}
                @if ($paginator->firstItem())
                    <span class="font-medium">{{ $paginator->firstItem() }}</span>
                    {!! __('to') !!}
                    <span class="font-medium">{{ $paginator->lastItem() }}</span>
                @else
                    {{ $paginator->count() }}
                @endif
                {!! __('of') !!}
                <span class="font-medium">{{ $paginator->total() }}</span>
                {!! __('results') !!}
            </div>

            {{-- Pagination --}}
            <div class="join" role="group" aria-label="Pagination">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <button
                        class="btn btn-disabled join-item"
                        aria-disabled="true"
                        aria-label="{{ __('pagination.previous') }}"
                    >
                        <span aria-hidden="true">«</span>
                    </button>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="btn join-item"
                        aria-label="{{ __('pagination.previous') }}"
                    >
                        <span aria-hidden="true">«</span>
                    </a>
                @endif

                {{-- Pages --}}
                @foreach ($elements as $element)
                    {{-- Dots --}}
                    @if (is_string($element))
                        <button class="btn btn-disabled join-item" aria-disabled="true" aria-label="More pages">
                            {{ $element }}
                        </button>
                    @endif

                    {{-- Page links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <button
                                    class="btn join-item btn-primary"
                                    aria-current="page"
                                    aria-label="Page {{ $page }}"
                                >
                                    {{ $page }}
                                </button>
                            @else
                                <a href="{{ $url }}" class="btn join-item" aria-label="Go to page {{ $page }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="btn join-item"
                        aria-label="{{ __('pagination.next') }}"
                    >
                        <span aria-hidden="true">»</span>
                    </a>
                @else
                    <button
                        class="btn btn-disabled join-item"
                        aria-disabled="true"
                        aria-label="{{ __('pagination.next') }}"
                    >
                        <span aria-hidden="true">»</span>
                    </button>
                @endif
            </div>
        </div>
    </nav>
@endif
