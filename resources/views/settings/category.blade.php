<x-layout.layout>
    <x-card>
        <x-settings.form.settings-form :title="$category->name" :settings="$settings" :action="route('settings.update')" method="PATCH" />
    </x-card>
</x-layout.layout>
