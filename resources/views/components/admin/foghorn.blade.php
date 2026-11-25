@props(['foghorn'])

<x-card.card data-pest="admin-foghorn">
    <x-slot name="header">
        <div class="flex flex-row items-center justify-between gap-2">
            <span>Foghorn</span>
            @if ($foghorn['connected'])
                <span class="badge badge-sm badge-success">Connected</span>
            @elseif ($foghorn['url'])
                <span class="badge badge-sm badge-error">Not reachable</span>
            @else
                <span class="badge badge-sm badge-ghost">Not set up</span>
            @endif
        </div>
    </x-slot>
    <div class="m-0 divider"></div>

    <p class="text-xs text-base-content/60">
        Lets room managers send desktop alerts to, and lock the screens of, the computers in their rooms.
        Make a token in Foghorn under <b>Settings → API tokens</b> with the <b>send</b>, <b>lock</b> and
        <b>read</b> scopes.
    </p>

    @if ($foghorn['connected'])
        <div class="text-sm" data-pest="foghorn-status">
            Connected as <b>{{ $foghorn['name'] }}</b>
            @if ($foghorn['version'])
                to Foghorn {{ $foghorn['version'] }}
            @endif
            <div class="flex gap-1 mt-1">
                @foreach (['send', 'lock', 'read'] as $scope)
                    <span class="badge badge-sm {{ in_array($scope, $foghorn['scopes'], true) ? 'badge-success' : 'badge-ghost opacity-50' }}">{{ $scope }}</span>
                @endforeach
            </div>
        </div>
    @elseif ($foghorn['error'])
        <div role="alert" class="alert alert-error alert-soft text-xs">{{ $foghorn['error'] }}</div>
    @endif

    <form method="POST" action="{{ route('admin.foghorn.update') }}" class="flex flex-col gap-3">
        @csrf
        @method('PATCH')

        <div class="form-control gap-1">
            <label class="label py-0" for="foghorn-url">
                <span class="label-text text-xs font-medium">Server address</span>
            </label>
            <input id="foghorn-url" type="url" name="foghorn_url" required
                value="{{ old('foghorn_url', $foghorn['url']) }}" placeholder="http://foghorn01:8080"
                class="input input-bordered input-sm w-full @error('foghorn_url') input-error @enderror" />
            @error('foghorn_url')
                <span class="text-error text-xs">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-control gap-1">
            <label class="label py-0" for="foghorn-token">
                <span class="label-text text-xs font-medium">API token</span>
            </label>
            <input id="foghorn-token" type="password" name="foghorn_token" autocomplete="off"
                placeholder="{{ $foghorn['has_token'] ? 'Leave blank to keep the current token' : 'fh_…' }}"
                class="input input-bordered input-sm w-full @error('foghorn_token') input-error @enderror" />
            @error('foghorn_token')
                <span class="text-error text-xs">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Test and save</button>
        </div>
    </form>

    @if ($foghorn['url'])
        <form method="POST" action="{{ route('admin.foghorn.destroy') }}"
            onsubmit="return confirm('Disconnect Foghorn? Room managers will no longer be able to send alerts.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-ghost btn-xs text-error">Disconnect</button>
        </form>
    @endif
</x-card.card>
