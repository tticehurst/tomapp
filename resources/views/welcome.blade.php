<x-layout.layout>
    <div class="flex flex-row gap-2">
        <x-card data-pest="my-rooms-card">
            <x-slot name="header">
                My rooms
            </x-slot>
        </x-card>

        <x-card data-pest="my-students-card">
            <x-slot name="header">
                My students
            </x-slot>
        </x-card>
    </div>
</x-layout.layout>
