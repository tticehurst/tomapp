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
            <div class="flex flex-wrap justify-start gap-1">
                <div class="flex max-w-full items-center gap-1.5 overflow-x-auto py-1 whitespace-nowrap">
                    @foreach ($permissions as $permission)
                        {{-- hasPermissionTo includes grants inherited from roles as well as direct assignments. --}}
                        <div class="badge badge-sm gap-1 {{ $user->hasPermissionTo($permission) ? 'badge-success' : 'badge-ghost opacity-50' }}">
                            <span>{{ $permission }}</span>
                        </div>
                    @endforeach
                </div>
                @if ($user->ldap)
                    <div class="badge gap-1 badge-sm badge-info">
                        <span>LDAP</span>
                    </div>
                @endif
            </div>
            <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:gap-4">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <div class="avatar size-10 shrink-0 rounded-box">
                        <img src="{{ $user->profile_icon }}" alt="{{ $user->name }}" />
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-row gap-2 truncate font-semibold">
                            <span> {{ $user->name }}{{ $user->ldap ? "@$domain" : '' }} </span>
                            @foreach ($user->getRoleNames() as $role)
                                <span class="badge badge-outline badge-sm">{{ $role }}</span>
                            @endforeach
                        </div>
                        <x-common.copy-text-tooltip text="{{ $user->email }}"></x-common.copy-text-tooltip>
                    </div>
                </div>

                <div class="flex shrink-0 gap-2 sm:justify-end">
                    <a
                        href="{{ route('admin.user.edit', $user) }}"
                        class="btn flex-1 btn-secondary btn-sm sm:flex-none"
                    >
                        Edit
                    </a>

                    <form action="{{ route('admin.user.destroy', $user) }}" method="POST" class="flex-1 sm:flex-none">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="btn w-full btn-sm btn-warning"
                            onclick="return confirm('Are you sure you want to delete this user?');"
                        >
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
