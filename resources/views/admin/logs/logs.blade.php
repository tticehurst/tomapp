<x-layout>
    <x-card class="max-w-full">
        <x-slot name="header">
            <div class="flex items-center justify-between">
                <span>System Logs</span>
                <span class="badge badge-ghost">{{ $logs->total() }} Total</span>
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
                                <span class="text-sm font-bold text-primary">
                                    {{ $log->actor->name ?? 'SYSTEM' }}
                                </span>

                                <p class="text-sm ml-1">{{ $log->log_content }}</p>
                            </div>

                            <div class="text-right shrink-0 flex flex-row gap-5">
                                @if ($log->ldap)
                                    <div class="badge badge-secondary h-4 min-h-0 text-[10px] px-1.5">LDAP</div>
                                @endif
                                <span class="text-xs text-base-content/50 whitespace-nowrap"
                                    title="Updated: {{ $log->updated_at }}">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    <span
                                        class="block text-[10px] opacity-70 uppercase">{{ $log->created_at->diffForHumans() }}</span>
                                </span>

                            </div>
                        </div>

                        <div class="flex gap-4 text-[11px] font-medium text-base-content/40 pl-8">
                            @if ($log->target_room_id)
                                <span>ROOM_ID: <span
                                        class="text-base-content/60">{{ $log->target_room_id }}</span></span>
                            @endif

                            @if ($log->target_user_id)
                                <span>TARGET_USER: <span
                                        class="text-base-content/60">{{ $log->target_user_id }}</span></span>
                            @endif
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
