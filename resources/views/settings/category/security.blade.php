<x-layout.layout>
    <x-card>
        <x-slot name="header">
            Security
        </x-slot>
        <div class="border-base-content/15 my-2 mb-2 border-t"></div>
        <x-settings.security :$user :$settings />
    </x-card>
</x-layout.layout>
