<x-layout>
    <x-card class="max-w-full">
        <x-slot name="header">
            <div class="flex w-full items-center justify-between p-4">
                <div class="flex-1">
                    <span class="font-semibold">System Logs</span>
                </div>

                <form method="GET" action="{{ route('logs') }}" class="flex flex-1 justify-center">
                    {{-- Keep the action filter while changing the search term so both filters remain active. --}}
                    @if (request('action'))
                        <input type="hidden" name="action" value="{{ request('action') }}" />
                    @endif
                    <label class="input-bordered input flex items-center gap-2">
                        <x-heroicon-o-magnifying-glass class="h-[1em] opacity-50" aria-hidden="true" />
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" />
                    </label>
                </form>

                <div class="flex flex-1 justify-end">
                    <span class="badge badge-ghost">{{ $logs->total() }} Total</span>
                </div>
            </div>

            {{-- Action filters --}}
            <div class="px-4 pb-4">
                <div data-pest="log-action-dropdown" class="dropdown">
                    <div tabindex="0" role="button" class="btn m-1 btn-outline btn-sm">
                        {{ request('action') ? str(request('action'))->replace('_', ' ')->title() : 'All Actions' }}
                        <x-heroicon-o-chevron-down class="h-4 w-4" aria-hidden="true" />
                    </div>
                    <ul
                        tabindex="-1"
                        class="dropdown-content menu z-10 w-52 rounded-box border border-base-200 bg-base-100 p-2 shadow-lg"
                    >
                        <li>
                            <a
                                href="{{ route('logs', array_filter(['q' => request('q')])) }}"
                                class="{{ !request('action') ? 'active' : '' }}"
                            >
                                All Actions
                            </a>
                        </li>
                        @foreach ($actions as $action)
                            <li>
                                <a href="{{ route('logs', array_filter(['q' => request('q'), 'action' => $action])) }}">
                                    {{ str($action)->replace('_', ' ')->title() }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </x-slot>

        <ul class="list rounded-box bg-base-100 shadow-sm">
            @forelse ($logs as $log)
                <li class="list-row flex border-b border-base-200 p-4 last:border-0">
                    <div class="flex w-full flex-col gap-1">
                        <div class="flex w-full items-center justify-between gap-4">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] text-base-content/30">#{{ $log->id }}</span>
                                <span class="badge h-4 min-h-0 badge-outline px-1.5 text-[10px] uppercase opacity-70">
                                    {{ $log->action }}
                                </span>
                                {{-- Actor records can be deleted while historical events remain. --}}
                                @if (isset($log->actor->id))
                                    <a
                                        class="text-primary underline"
                                        href="{{ route('admin.user.edit', $log->actor->id) }}"
                                    >
                                        {{ $log->actor->name }}
                                    </a>
                                @else
                                    <span class="text-base-content/50 line-through">Deleted User</span>
                                @endif

                                <p class="ml-1 text-sm">{{ $log->log_content }}</p>
                                @if ($log->target_room_id)
                                    <span class="text-base-content/60">{{ $log->target_room_id }}</span>
                                @endif

                                @if ($log->target_user_id)
                                    <a
                                        href="{{ route('admin.user.edit', $log->target_user_id) }}"
                                        class="text-base-content/60 underline"
                                    >
                                        {{ $log->targetUser->name }}
                                    </a>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-row items-center gap-5 text-right">
                                @if ($log->ldap)
                                    <div class="badge h-4 min-h-0 px-1.5 text-[10px] badge-secondary">LDAP</div>
                                @endif

                                <div class="flex flex-col">
                                    @if ($log->ip_address)
                                        <span
                                            class="text-[10px] font-bold whitespace-nowrap text-base-content/50"
                                            title="IP Address: {{ $log->ip_address }}"
                                        >
                                            {{ $log->ip_address }}
                                        </span>
                                    @endif

                                    <span
                                        class="text-xs whitespace-nowrap text-base-content/50"
                                        title="Updated: {{ $log->updated_at }}"
                                    >
                                        {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    </span>
                                    <span class="block text-[10px] uppercase opacity-70">
                                        {{ $log->created_at->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-base-content/50">No logs recorded.</li>
            @endforelse
        </ul>

        <div class="mt-6 flex flex-col justify-center">{{ $logs->links('components.common.pagination') }}</div>
    </x-card>
</x-layout>
