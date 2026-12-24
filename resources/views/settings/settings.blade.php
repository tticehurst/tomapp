<x-layout.layout>
    <div class="mx-auto grid w-full max-w-5xl grid-cols-2 gap-3 p-4 sm:grid-cols-3 sm:gap-6 sm:p-6 lg:grid-cols-4">
        @foreach ($categories as $category)
            @if (collect($category->permissions)->contains(fn($permission) => $user->hasPermissionTo($permission, "web")))
                <x-card.category-card :$category href="/settings/{{ $category->slug }}" />
            @endif
        @endforeach
    </div>
</x-layout.layout>
