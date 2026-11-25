<x-layout.layout>
    <div class="max-w-3xl justify-self-center-safe w-full">
        <x-foghorn.nav />

        <x-card class="max-w-3xl">
            <x-slot name="header">
                <div>
                    <h1 class="text-2xl font-bold">Send an alert or lock screens</h1>
                    <p class="text-sm font-normal text-base-content/60">
                        Through Foghorn, within a second or two. To reach one computer, open it from its room.
                    </p>
                </div>
            </x-slot>

            @if (!$foghornReady)
                <div role="alert" class="alert alert-soft text-sm">
                    Foghorn is not connected yet.
                    @role('admin')
                        Connect it in the Foghorn card on the <a href="{{ route('admin') }}" class="link">admin page</a>.
                    @else
                        Ask an administrator to connect it.
                    @endrole
                </div>
            @elseif ($rooms->isEmpty() && !$canSendToEveryone)
                <div role="alert" class="alert alert-soft text-sm">
                    You don't manage any rooms yet, so there is nowhere to send to. An administrator can add you to rooms.
                </div>
            @else
                <div x-data="{ mode: @js(old('duration_minutes') ? 'lock' : 'alert') }" class="flex flex-col gap-4">
                    @if ($canLock)
                        <div class="join">
                            <button type="button" class="join-item btn btn-sm" :class="mode === 'alert' && 'btn-active btn-primary'" @click="mode = 'alert'">Alert</button>
                            <button type="button" class="join-item btn btn-sm" :class="mode === 'lock' && 'btn-active btn-secondary'" @click="mode = 'lock'">Lock screens</button>
                        </div>
                    @endif

                    <form x-show="mode === 'alert'" method="POST" action="{{ route('alerts.store') }}"
                        class="flex flex-col gap-4" data-pest="send-alert-form">
                        @csrf
                        <x-foghorn.audience :rooms="$rooms" :canSendToEveryone="$canSendToEveryone" />
                        <x-foghorn.alert-fields :options="$formOptions" />
                        <div>
                            <button type="submit" class="btn btn-primary btn-sm">Send alert</button>
                        </div>
                    </form>

                    @if ($canLock)
                        <form x-show="mode === 'lock'" x-cloak method="POST" action="{{ route('alerts.lock') }}"
                            class="flex flex-col gap-4" data-pest="send-lock-form">
                            @csrf
                            <x-foghorn.audience :rooms="$rooms" :canSendToEveryone="$canSendToEveryone" />
                            <x-foghorn.lock-fields />
                            <p class="text-xs text-base-content/60">
                                Alerts still show above a locked screen. The lock lifts itself after the minutes you set, even if
                                the server goes away.
                            </p>
                            <div>
                                <button type="submit" class="btn btn-secondary btn-sm">Lock screens</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </x-card>
    </div>
</x-layout.layout>
