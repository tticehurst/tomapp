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
                                <select name="settings[{{ $setting->key }}]" class="select select-bordered w-full">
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
                <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
            </div>
        </form>
    </div>
</x-card.card>
