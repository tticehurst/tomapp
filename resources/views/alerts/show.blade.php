<x-layout.layout>
    <div class="max-w-4xl justify-self-center-safe w-full">
        <x-foghorn.nav />

        <x-card class="max-w-4xl">
            <x-slot name="header">
                <div class="flex items-start justify-between w-full gap-4">
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold">{{ $action->title }}</h1>
                        <p class="text-sm font-normal text-base-content/60">
                            To {{ $action->target_label }}
                            @if ($action->user)
                                · by {{ $action->user->name }}
                            @endif
                            · {{ $action->created_at->timezone(config('app.timezone'))->format('j M Y H:i') }}
                        </p>
                    </div>
                    @php($recallable = !$action->finished_at && ($detail['status'] ?? 'active') === 'active')
                    @if ($recallable)
                        <form method="POST" action="{{ route('alerts.recall', $action) }}"
                            onsubmit="return confirm('Take this alert off every screen?')">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm">Recall</button>
                        </form>
                    @endif
                </div>
            </x-slot>

            @if ($error)
                <div role="alert" class="alert alert-error alert-soft text-sm">Foghorn could not say how this alert went: {{ $error }}</div>
            @elseif ($detail)
                @php($totals = $detail['totals'] ?? [])
                @php($spec = $detail['spec'] ?? [])
                <div class="flex flex-wrap gap-2 items-center">
                    <span class="badge {{ ($detail['status'] ?? '') === 'active' ? 'badge-success' : 'badge-ghost' }}">{{ ucfirst($detail['status'] ?? 'unknown') }}</span>
                    <span class="badge badge-outline">{{ ['info' => 'Notice', 'warning' => 'Warning', 'critical' => 'Urgent'][$spec['level'] ?? 'info'] ?? 'Notice' }}</span>
                    <span class="badge badge-outline">{{ ['corner' => 'Corner', 'center' => 'Centre', 'fullscreen' => 'Full screen'][$spec['display'] ?? 'corner'] ?? '' }}</span>
                </div>

                @if (filled($spec['message'] ?? null))
                    <p class="whitespace-pre-line text-sm">{{ $spec['message'] }}</p>
                @endif

                <div class="stats stats-horizontal shadow-sm bg-base-200/50" data-pest="alert-totals">
                    <div class="stat py-2"><div class="stat-title">Sent to</div><div class="stat-value text-2xl">{{ $totals['sent'] ?? 0 }}</div></div>
                    <div class="stat py-2"><div class="stat-title">Seen</div><div class="stat-value text-2xl">{{ $totals['displayed'] ?? 0 }}</div></div>
                    @if (($spec['require_ack'] ?? false))
                        <div class="stat py-2"><div class="stat-title">Acknowledged</div><div class="stat-value text-2xl">{{ $totals['acked'] ?? 0 }}</div></div>
                    @endif
                </div>

                @if (!empty($totals['responses']))
                    <div>
                        <h2 class="font-semibold text-sm mb-1">Replies</h2>
                        <ul class="flex flex-wrap gap-2" data-pest="alert-replies">
                            @foreach ($totals['responses'] as $reply => $count)
                                <li class="badge badge-lg badge-outline gap-2">{{ $reply }} <b>{{ $count }}</b></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="divider m-0"></div>
                <h2 class="font-semibold text-sm">Each computer</h2>
                <div class="overflow-x-auto">
                    <table class="table table-sm" data-pest="alert-deliveries">
                        <thead>
                            <tr><th>Computer</th><th>User</th><th>Seen</th><th>Closed</th>@if (!empty($totals['responses']))<th>Reply</th>@endif</tr>
                        </thead>
                        <tbody>
                            @php($time = fn ($t) => filled($t) ? \Illuminate\Support\Carbon::parse($t)->timezone(config('app.timezone'))->format('H:i:s') : '')
                            @forelse ($detail['deliveries'] ?? [] as $d)
                                <tr>
                                    <td class="font-mono">{{ $d['hostname'] ?? '' }}</td>
                                    <td>{{ $d['user'] ?? '' }}</td>
                                    <td>{{ $time($d['displayed_at'] ?? null) ?: 'Not yet' }}</td>
                                    <td>
                                        {{ $time($d['acked_at'] ?? null) ?: $time($d['closed_at'] ?? null) }}
                                        @if (($d['close_reason'] ?? '') === 'recalled')
                                            <span class="text-base-content/50">(recalled)</span>
                                        @elseif (($d['close_reason'] ?? '') === 'timeout')
                                            <span class="text-base-content/50">(closed itself)</span>
                                        @endif
                                    </td>
                                    @if (!empty($totals['responses']))
                                        <td>{{ $d['response'] ?? '' }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-base-content/60">No computer has picked it up yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-layout.layout>
