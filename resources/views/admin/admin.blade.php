<x-layout>
    <x-card>
        <x-slot name="header">List of users</x-slot>

        <ul class="list">
            @foreach ($users as $user)
                <li class="list-row">
                    <img class="size-10 rounded-box" src="https://img.daisyui.com/images/profile/demo/3@94.webp" />

                    <div>
                        <div>{{ $user->name }}</div>
                        <div class="text-xs uppercase font-semibold opacity-60">{{ $user->email }}</div>
                    </div>

                    <div class="text-xs font-semibold opacity-60">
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

                    <button class="btn btn-secondary btn-sm">
                        <a href="{{ route('admin.user', $user->id) }}">Edit</a>
                    </button>
                </li>
            @endforeach
        </ul>
    </x-card>
</x-layout>
