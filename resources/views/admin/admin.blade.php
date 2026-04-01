<x-layout.layout>
    <x-card.card>
        <x-slot name="header">List of users</x-slot>

        <ul class="list">
            @foreach ($users as $user)
                <li class="list-row">
                    <img class="size-10 rounded-box" src="{{ $user->profile_icon }}" />

                    <div>
                        <div>{{ $user->name }}</div>
                        <div class="text-xs uppercase font-semibold opacity-60">{{ $user->email }}</div>
                    </div>

                    <div class="text-xs font-semibold opacity-60 mr-5">
                        <div class="uppercase font-extrabold">Access:</div>

                        @foreach ($user->accessLevel->toArray() as $key => $value)
                            @if (str_starts_with($key, 'access_'))
                                <div class="flex justify-between gap-5">
                                    <span>{{ Str::headline(str_replace('access_', '', $key)) }}</span>
                                    <span class="font-bold text-right tabular-nums">{{ $value }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="flex flex-col justify-center gap-2">
                        <a href="{{ route('admin.user.edit', $user) }}" class="w-full">
                            <button class="btn btn-secondary btn-sm w-16">
                                Edit
                            </button>
                        </a>

                        <form action="{{ route('admin.user.destroy', $user) }}" method="POST" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-warning btn-sm w-16"
                                onclick="return confirm('Are you sure you want to delete this user?')">
                                Delete
                            </button>
                        </form>

                    </div>

                </li>
            @endforeach
        </ul>
    </x-card.card>
</x-layout.layout>
