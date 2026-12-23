<form method="GET" action="{{ route($route) }}">
    <label class="input-bordered input flex items-center gap-2">
        <x-heroicon-o-magnifying-glass class="h-[1em] opacity-50" aria-hidden="true" />
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" />
    </label>
</form>
