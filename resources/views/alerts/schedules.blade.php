<x-layout.layout>
    <div class="max-w-4xl justify-self-center-safe w-full">
        <x-foghorn.nav />

        <x-card class="max-w-4xl">
            <x-slot name="header">
                <div>
                    <h1 class="text-2xl font-bold">Scheduled alerts</h1>
                    <p class="text-sm font-normal text-base-content/60">
                        Foghorn sends these by itself, once or every week. Times are the Foghorn server's.
                    </p>
                </div>
            </x-slot>

            @if ($error)
                <div role="alert" class="alert alert-error alert-soft text-sm">Foghorn could not list its schedules: {{ $error }}</div>
            @endif

            <ul class="list rounded-box bg-base-100" data-pest="schedules">
                @forelse ($schedules as $schedule)
                    @php($state = $live[$schedule->foghorn_id] ?? null)
                    <li class="list-row items-center">
                        <div class="list-col-grow min-w-0">
                            <div class="font-medium truncate flex items-center gap-2">
                                {{ $schedule->title }}
                                @if ($state && !($state['enabled'] ?? true))
                                    <span class="badge badge-sm badge-ghost">Paused</span>
                                @endif
                            </div>
                            <div class="text-xs text-base-content/60">
                                to {{ $schedule->target_label }}
                                @if ($state)
                                    ·
                                    @if (filled($state['once'] ?? null))
                                        once, {{ \Illuminate\Support\Carbon::parse($state['once'])->format('j M Y H:i') }}
                                    @else
                                        {{ collect($state['days'] ?? [])->sortBy(fn ($d) => ($d + 6) % 7)->map(fn ($d) => $days[$d] ?? $d)->join(', ') }} at {{ $state['time'] ?? '' }}
                                    @endif
                                    @if (filled($state['next_run'] ?? null) && !str_starts_with($state['next_run'], '0001'))
                                        · next {{ \Illuminate\Support\Carbon::parse($state['next_run'])->timezone(config('app.timezone'))->format('D j M H:i') }}
                                    @endif
                                    @if (filled($state['last_error'] ?? null))
                                        <div class="text-error">{{ $state['last_error'] }}</div>
                                    @endif
                                @elseif ($state === null && $live !== null)
                                    · <span class="text-error">no longer in Foghorn</span>
                                @endif
                                @if ($schedule->user)
                                    · by {{ $schedule->user->name }}
                                @endif
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <form method="POST" action="{{ route('schedules.run', $schedule) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-xs">Send now</button>
                            </form>
                            <form method="POST" action="{{ route('schedules.toggle', $schedule) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-xs">{{ $state && !($state['enabled'] ?? true) ? 'Resume' : 'Pause' }}</button>
                            </form>
                            <form method="POST" action="{{ route('schedules.destroy', $schedule) }}"
                                onsubmit="return confirm('Delete this schedule?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-xs text-error">Delete</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="list-row justify-center text-sm text-base-content/60">Nothing scheduled.</li>
                @endforelse
            </ul>
        </x-card>

        @if ($foghornReady && ($rooms->isNotEmpty() || $canSendToEveryone))
            <x-card class="max-w-4xl mt-2">
                <x-slot name="header">New schedule</x-slot>

                <form method="POST" action="{{ route('schedules.store') }}" class="flex flex-col gap-4"
                    x-data="{ when: @js(old('when', 'weekly')) }" data-pest="schedule-form">
                    @csrf
                    <div class="form-control gap-1">
                        <label class="label py-0" for="schedule-name"><span class="label-text text-xs font-medium">Name (optional)</span></label>
                        <input id="schedule-name" type="text" name="name" maxlength="80" value="{{ old('name') }}"
                            placeholder="Home time" class="input input-bordered input-sm w-full" />
                    </div>

                    <x-foghorn.audience :rooms="$rooms" :canSendToEveryone="$canSendToEveryone" />

                    <fieldset class="flex flex-col gap-2">
                        <legend class="text-xs font-medium mb-1">When</legend>
                        <div class="join">
                            <label class="join-item btn btn-sm" :class="when === 'weekly' && 'btn-active btn-primary'">
                                <input type="radio" name="when" value="weekly" class="hidden" x-model="when" /> Every week
                            </label>
                            <label class="join-item btn btn-sm" :class="when === 'once' && 'btn-active btn-primary'">
                                <input type="radio" name="when" value="once" class="hidden" x-model="when" /> Once
                            </label>
                        </div>
                        <div x-show="when === 'weekly'" class="flex flex-wrap items-end gap-3">
                            <div class="flex gap-1">
                                @foreach ($days as $num => $day)
                                    <label class="label cursor-pointer flex-col gap-0 py-0">
                                        <span class="label-text text-xs">{{ $day }}</span>
                                        <input type="checkbox" name="days[]" value="{{ $num }}" class="checkbox checkbox-sm"
                                            @checked(in_array((string) $num, array_map('strval', (array) old('days', ['1', '2', '3', '4', '5'])), true)) />
                                    </label>
                                @endforeach
                            </div>
                            <input type="time" name="time" value="{{ old('time', '15:50') }}" class="input input-bordered input-sm w-32" />
                        </div>
                        <div x-show="when === 'once'" x-cloak>
                            <input type="datetime-local" name="once" value="{{ old('once') }}" class="input input-bordered input-sm" />
                        </div>
                    </fieldset>

                    <x-foghorn.alert-fields :options="$formOptions" />

                    <p class="text-xs text-base-content/60">
                        A room's computers are looked up now. If a room's computers change, delete and recreate its schedules.
                    </p>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">Schedule</button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
</x-layout.layout>
