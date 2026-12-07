<x-layout>
    <x-card class="max-w-full">
        <x-slot name="header">
            <div class="flex items-center justify-between w-full p-4">
                <div class="flex-1">
                    <span class="font-semibold">System Logs</span>
                </div>

                <form method="GET" action="{{ route('logs') }}" class="flex-1 flex justify-center">
                    @if (request('action'))
                        <input type="hidden" name="action" value="{{ request('action') }}" />
                    @endif
                    <label class="input input-bordered flex items-center gap-2">
                        <svg class="h-[1em] opacity-50" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <g stroke-linejoin="round" stroke-linecap="round" stroke-width="2.5" fill="none"
                                stroke="currentColor">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </g>
                        </svg>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" />
                    </label>
                </form>

                <div class="flex-1 flex justify-end">
                    <span class="badge badge-ghost">{{ $logs->total() }} Total</span>
                </div>
            </div>

            {{-- Action filters --}}
            <div class="px-4 pb-4">
                <div data-pest="log-action-dropdown" class="dropdown">
                    <div tabindex="0" role="button" class="btn btn-sm btn-outline m-1">
                        {{ request('action') ? str(request('action'))->replace('_', ' ')->title() : 'All Actions' }}
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <ul tabindex="-1"
                        class="dropdown-content menu bg-base-100 rounded-box z-10 w-52 p-2 shadow-lg border border-base-200">
                        <li>
                            <a href="{{ route('logs', array_filter(['q' => request('q')])) }}"
                                class="{{ !request('action') ? 'active' : '' }}">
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

        <ul class="list bg-base-100 rounded-box shadow-sm">
            @forelse ($logs as $log)
                <li class="list-row border-b last:border-0 border-base-200 p-4 flex">
                    <div class="flex flex-col gap-1 w-full">
                        <div class="flex items-center justify-between w-full gap-4">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] text-base-content/30">#{{ $log->id }}</span>
                                <span class="badge badge-outline text-[10px] h-4 min-h-0 px-1.5 uppercase opacity-70">
                                    {{ $log->action }}
                                </span>
                                @if (isset($log->actor->id))
                                    <a class="text-primary underline"
                                        href="{{ route('admin.user.edit', $log->actor->id) }}">
                                        {{ $log->actor->name }}
                                    </a>
                                @else
                                    <span class="text-base-content/50 line-through">Deleted User</span>
                                @endif

                                <p class="text-sm ml-1">{{ $log->log_content }}</p>
                                @if ($log->target_room_id)
                                    <span class="text-base-content/60">{{ $log->target_room_id }}</span>
                                @endif

                                @if ($log->target_user_id)
                                    <a href="{{ route('admin.user.edit', $log->target_user_id) }}"
                                        class="text-base-content/60 underline">
                                        {{ $log->targetUser->name }}
                                    </a>
                                @endif
                            </div>

                            <div class="text-right shrink-0 flex flex-row gap-5 items-center">
                                @if ($log->ldap)
                                    <div class="badge badge-secondary h-4 min-h-0 text-[10px] px-1.5">LDAP</div>
                                @endif


                                <div class="flex flex-col">
                                    @if ($log->ip_address)
                                        <span class="text-[10px] text-base-content/50 whitespace-nowrap font-bold"
                                            title="IP Address: {{ $log->ip_address }}">
                                            {{ $log->ip_address }}
                                        </span>
                                    @endif

                                    <span class="text-xs text-base-content/50 whitespace-nowrap"
                                        title="Updated: {{ $log->updated_at }}">
                                        {{ $log->created_at->format('Y-m-d H:i:s') }}

                                    </span>
                                    <span class="block text-[10px] opacity-70 uppercase">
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

        <div class="mt-6 flex justify-center flex-col">
            {{ $logs->links('components.pagination') }}
        </div>
    </x-card>
</x-layout>
