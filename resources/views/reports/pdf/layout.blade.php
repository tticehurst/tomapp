{{--
    Shared layout for every PDF report.
    Tcpdf only understands a limited subset of HTML/CSS, so keep styles inline and simple.
--}}
<h1 style="font-size: 20pt; color: #1f2937">{{ $document->title }}</h1>
@if ($document->subtitle)
    <p style="font-size: 11pt; color: #374151">{{ $document->subtitle }}</p>
@endif
<p style="font-size: 9pt; color: #6b7280">Generated {{ $generatedAt->format('d M Y H:i') }}</p>
<br />

@foreach ($document->sections() as $section)
    <h2 style="font-size: 13pt; color: #1f2937">{{ $section['heading'] }}</h2>

    @switch ($section['type'])
        @case ('key_value')
            <table cellpadding="4" cellspacing="0" style="font-size: 10pt">
                @foreach ($section['pairs'] as $label => $value)
                    <tr>
                        <td width="20%"><b>{{ $label }}</b></td>
                        <td width="80%">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
            @break
        @case ('list')
            @if (empty($section['items']))
                <p style="font-size: 10pt"><i style="color: #6b7280">None</i></p>
            @else
                <p style="font-size: 10pt">
                    @foreach ($section['items'] as $item)
                        &bull; {{ $item }}
                        @if (! $loop->last)
                            <br />
                        @endif
                    @endforeach
                </p>
            @endif
            @break
        @case ('table')
            <table cellpadding="4" cellspacing="0" style="font-size: 9pt">
                <thead>
                    <tr style="background-color: #1f2937; color: #ffffff">
                        @foreach ($section['columns'] as [$label, $width])
                            <th width="{{ $width }}%"><b>{{ $label }}</b></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    {{-- Make absent values visible in a printed table instead of leaving visually ambiguous blank cells. --}}
                    @forelse ($section['rows'] as $row)
                        <tr style="background-color:{{ $loop->even ? '#f3f4f6' : '#ffffff' }};">
                            @foreach ($row as $cell)
                                <td>{{ $cell === null || $cell === '' ? '-' : $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($section['columns']) }}"><i>{{ $section['empty'] }}</i></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @break
        @case ('text')
            <p style="font-size: 10pt">{{ $section['body'] }}</p>
            @break
    @endswitch

    <br />
@endforeach
