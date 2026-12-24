<x-layout.layout>
    <x-card class="max-w-full">
        <x-slot name="header">
            <div class="flex w-full items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold">Available Reports</h2>
                    <p class="text-sm font-normal text-base-content/60">
                        Generate and download reports from your directory data.
                    </p>
                </div>
            </div>
        </x-slot>

        <ul class="list rounded-box bg-base-100">
            @forelse ($reports as $key => $report)
                <li class="list-row items-center transition-colors hover:bg-base-200/60">
                    {{-- Icon --}}
                    <div class="flex size-10 items-center justify-center rounded-box bg-primary/10 text-primary">
                        <x-heroicon-o-document-text class="size-5" aria-hidden="true" />
                    </div>

                    {{-- Title + description --}}
                    <div class="list-col-grow">
                        <div class="font-medium">{{ $report['name'] }}</div>
                        <div class="text-xs text-base-content/60">{{ $report['description'] ?? '' }}</div>
                    </div>

                    {{-- Action --}}
                    {{-- The controller filters these lists by both the viewer's access and each report's supported formats. --}}
                    @if (isset($reportsThatCanBePdf[$key]))
                        <form method="POST" action="{{ route('reports.generate.pdf', $key) }}" target="_blank">
                            @csrf
                            <button type="submit" class="btn gap-2 btn-primary btn-sm">
                                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                                PDF
                            </button>
                        </form>
                    @endif

                    @if (isset($reportsThatCanBeCSV[$key]))
                        <form method="POST" action="{{ route('reports.generate.csv', $key) }}" target="_blank">
                            @csrf
                            <button type="submit" class="btn gap-2 btn-secondary btn-sm">
                                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                                CSV
                            </button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="list-row justify-center text-sm text-base-content/60">
                    You don't have access to any reports.
                </li>
            @endforelse
        </ul>
    </x-card>
</x-layout.layout>
