<x-card.card>
    <x-slot name="header">
        <div class="flex flex-row justify-between">
            <span>List of {{ config('app.name') }} users</span>
            <x-common.searchbox route="admin" />
        </div>
    </x-slot>
    {{-- make a divider --}}
    <div class="divider m-0"></div>
    <ul>
        @foreach ($users as $user)
            <div class="flex flex-wrap gap-1 justify-start">
                <div class="flex items-center gap-1.5 overflow-x-auto max-w-full whitespace-nowrap py-1">
                    @foreach ($permissions as $permission)
                        <div
                            class="badge badge-sm gap-1 {{ $user->hasPermissionTo($permission) ? 'badge-success' : 'badge-ghost opacity-50' }}">
                            <span>{{ $permission }}</span>
                        </div>
                    @endforeach
                </div>
                @if ($user->ldap)
                    <div class="badge badge-sm gap-1 badge-info">
                        <span>LDAP</span>
                    </div>
                @endif
            </div>
            <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:gap-4">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="avatar shrink-0 size-10 rounded-box">
                        <img src="{{ $user->profile_icon }}" alt="{{ $user->name }}" />
                    </div>

                    <div class="min-w-0">
                        <div class="font-semibold truncate flex flex-row gap-2">
                            <span>
                                {{ $user->name }}{{ $user->ldap ? "@$domain" : '' }}
                            </span>
                            @foreach ($user->getRoleNames() as $role)
                                <span class="badge badge-sm badge-outline">{{ $role }}</span>
                            @endforeach
                        </div>
                        <x-common.copy-text-tooltip text="{{ $user->email }}"></x-common.copy-text-tooltip>
                    </div>
                </div>

                <div class="flex gap-2 sm:justify-end shrink-0">
                    <a href="{{ route('admin.user.edit', $user) }}"
                        class="btn btn-secondary btn-sm flex-1 sm:flex-none">
                        Edit
                    </a>

                    <form action="{{ route('admin.user.destroy', $user) }}" method="POST" class="flex-1 sm:flex-none">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-warning btn-sm w-full"
                            onclick="return confirm('Are you sure you want to delete this user?')">
                            Delete
                        </button>
                    </form>
                </div>
            </li>

            <div class="divider m-0"></div>
        @endforeach
    </ul>
    <x-common.pagination :paginator="$users" />

</x-card.card>
