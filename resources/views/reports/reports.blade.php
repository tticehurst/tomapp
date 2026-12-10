<x-layout.layout>
    <x-card class="max-w-full">
        <x-slot name="header">
            <div class="flex items-center justify-between w-full">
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
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>

                    {{-- Title + description --}}
                    <div class="list-col-grow">
                        <div class="font-medium">{{ $report['name'] }}</div>
                        <div class="text-xs text-base-content/60">{{ $report['description'] ?? '' }}</div>
                    </div>

                    {{-- Action --}}
                    @if (isset($reportsThatCanBePdf[$key]))
                        <form method="POST" action="{{ route('reports.generate.pdf', $key) }}" target="_blank">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12M12 16.5V3" />
                                </svg>
                                PDF
                            </button>
                        </form>
                    @endif

                    @if (isset($reportsThatCanBeCSV[$key]))
                        <form method="POST" action="{{ route('reports.generate.csv', $key) }}" target="_blank">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12M12 16.5V3" />
                                </svg>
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
