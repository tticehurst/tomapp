@props(['locks'])

{{-- Locks in force, each with an Unlock button (only when the viewer may lift it). --}}
@if ($locks->isNotEmpty())
    <ul class="flex flex-col gap-2" data-pest="active-locks">
        @foreach ($locks as $lock)
            <li class="alert alert-warning alert-soft flex flex-wrap items-center justify-between gap-2 py-2">
                <div class="text-sm">
                    <b>{{ ucfirst($lock->target_label) }}</b> locked until {{ $lock->ends_at->timezone(config('app.timezone'))->format('H:i') }}
                    @if ($lock->user)
                        <span class="text-base-content/60">by {{ $lock->user->name }}</span>
                    @endif
                    @if ($lock->title)
                        <div class="text-xs text-base-content/70">“{{ $lock->title }}”</div>
                    @endif
                </div>
                @if (app(\App\Services\Foghorn\FoghornAlertService::class)->canUnlock(auth()->user(), $lock))
                    <form method="POST" action="{{ route('locks.unlock', $lock) }}">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-sm">Unlock now</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif
