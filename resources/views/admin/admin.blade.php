<x-layout.layout>
    <x-slot name="sidebar">
        <x-layout.sidebar.sidebar-link>

        </x-layout.sidebar.sidebar-link>
    </x-slot>

    <div class="flex flex-row flex-wrap gap-6">
        <x-card.card>
            <x-slot name="header">List of users</x-slot>
            {{-- make a divider --}}
            <div class="divider m-0"></div>
            <ul>
                @foreach ($users as $user)
                    <div class="flex flex-wrap gap-1 justify-start">
                        @foreach ($user->accessLevel->toArray() as $key => $value)
                            @if (str_starts_with($key, 'access_'))
                                <div
                                    class="badge badge-sm gap-1 {{ $value === 1 ? 'badge-success' : 'badge-ghost opacity-50' }}">
                                    <span>{{ Str::headline(str_replace('access_', '', $key)) }}</span>
                                </div>
                            @endif
                        @endforeach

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
                                <div class="font-semibold truncate">{{ $user->name }}</div>
                                <div class="tooltip tooltip-bottom before:text-xs" data-tip="{{ $user->email }}">
                                    <p class="text-xs opacity-60 truncate">{{ $user->email }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-2 sm:justify-end shrink-0">
                            <a href="{{ route('admin.user.edit', $user) }}"
                                class="btn btn-secondary btn-sm flex-1 sm:flex-none">
                                Edit
                            </a>

                            <form action="{{ route('admin.user.destroy', $user) }}" method="POST"
                                class="flex-1 sm:flex-none">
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
            <x-pagination :paginator="$users" />

        </x-card.card>

        <x-card.card>
            <x-slot name="header">Manage rooms</x-slot>
        </x-card.card>


        <x-card.card>
            <x-slot name="header">Settings</x-slot>
            <div class="m-0 divider"></div>
            <div class="flex flex-col gap-4">
                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="flex flex-col gap-4">
                        @foreach ($settings as $setting)
                            <div class="flex items-center gap-4">
                                <div class="font-semibold w-48">{{ ucfirst(str_replace('_', ' ', $setting->key)) }}
                                </div>
                                <div class="flex-1">
                                    @if ($setting->valid_entries)
                                        <select name="settings[{{ $setting->key }}]"
                                            class="select select-bordered w-full">
                                            @foreach (json_decode($setting->valid_entries) as $entry)
                                                <option value="{{ $entry }}"
                                                    {{ $setting->value == $entry ? 'selected' : '' }}>
                                                    {{ ucfirst(str_replace('_', ' ', $entry)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" name="settings[{{ $setting->key }}]"
                                            class="input input-bordered w-full" value="{{ $setting->value }}" />
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        </x-card.card>
    </div>
</x-layout.layout>
