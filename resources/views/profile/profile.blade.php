<x-layout>
    <x-card>
        {{ $user }}
        <x-slot name="header">Profile - {{ $user->name }}</x-slot>
    </x-card>
</x-layout>
