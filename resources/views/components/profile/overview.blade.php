{{-- Avatar & Basic Info --}}
<div class="flex items-center gap-4">
    <div class="avatar">
        <div class="w-16 h-16 ring ring-primary ring-offset-base-100 ring-offset-2">
            <img src="{{ $user->profile_icon }}" alt="Avatar of {{ $user->name }}">
        </div>
    </div>
    <div>
        <h2 class="text-xl font-bold text-base-content">
            {{ $user->name }}{{ $user->ldap ? "@{$domain}" : '' }}
        </h2>
        <x-copy-text-tooltip text="{{ $user->name }}"></x-copy-text-tooltip>
        <div class="flex items-center gap-2 mt-1">
            @if ($user->email_verified_at)
                <span class="badge badge-success badge-sm gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Verified
                </span>
            @else
                <span class="badge badge-warning badge-sm">Unverified</span>
            @endif

            @if ($user->ldap)
                <span class="badge badge-info badge-sm">LDAP</span>
            @endif
        </div>
        <div class="flex items-center gap-2 mt-1">
            @foreach ($user->getRoleNames() as $role)
                <span class="badge badge-sm badge-outline">{{ $role }}</span>
            @endforeach
        </div>
    </div>
</div>

<div class="divider my-0"></div>

{{-- Details Grid --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="flex flex-col gap-1">
        <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Last Login</span>
        <span class="text-sm text-base-content">
            {{ $user->logged_in_at ? $user->logged_in_at->diffForHumans() : '—' }}
        </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Member Since</span>
        <span class="text-sm text-base-content">
            {{ $user->created_at->format('d M Y') }}
        </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Last Updated</span>
        <span class="text-sm text-base-content">
            {{ $user->updated_at->format('d M Y, H:i') }}
        </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-xs font-semibold uppercase tracking-wider text-base-content/40">Updated By</span>
        <span class="text-sm text-base-content">
            {{ $user->updatedBy->name ?? '—' }}
        </span>
    </div>
</div>

<div class="divider my-0"></div>
