{{-- Avatar & Basic Info --}}
<div class="flex items-center gap-4">
    <div class="avatar">
        <div class="ring-primary ring-offset-base-100 h-16 w-16 ring ring-offset-2">
            <img src="{{ $user->profile_icon }}" alt="Avatar of {{ $user->name }}" />
        </div>
    </div>
    <div>
        <h2 class="text-base-content text-xl font-bold">{{ $user->name }}{{ $user->ldap ? "@{$domain}" : "" }}</h2>
        <x-common.copy-text-tooltip text="{{ $user->name }}"></x-common.copy-text-tooltip>
        <div class="mt-1 flex items-center gap-2">
            @if ($user->email_verified_at)
                <x-common.status-badge type="success" text="Verified" />
            @else
                <x-common.status-badge type="warning" text="Unverified" />
            @endif

            @if ($user->ldap)
                <span class="badge badge-sm badge-info">LDAP</span>
            @endif
        </div>
        <div class="mt-1 flex items-center gap-2">
            @foreach ($user->getRoleNames() as $role)
                <span class="badge badge-outline badge-sm">{{ $role }}</span>
            @endforeach
        </div>
    </div>
</div>

<div class="divider my-0"></div>

{{-- Details Grid --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="flex flex-col gap-1">
        <span class="text-base-content/40 text-xs font-semibold tracking-wider uppercase">Last Login</span>
        <span class="text-base-content text-sm">
            {{
                $user->logged_in_at
                    ? $user->logged_in_at->diffForHumans()
                    : "—"
            }}
        </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-base-content/40 text-xs font-semibold tracking-wider uppercase">Member Since</span>
        <span class="text-base-content text-sm"> {{ $user->created_at->format("d M Y") }} </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-base-content/40 text-xs font-semibold tracking-wider uppercase">Last Updated</span>
        <span class="text-base-content text-sm"> {{ $user->updated_at->format("d M Y, H:i") }} </span>
    </div>

    <div class="flex flex-col gap-1">
        <span class="text-base-content/40 text-xs font-semibold tracking-wider uppercase">Updated By</span>
        <span class="text-base-content text-sm"> {{ $user->updatedBy->name ?? "—" }} </span>
    </div>
</div>

<div class="divider my-0"></div>
