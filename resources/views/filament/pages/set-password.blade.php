<x-filament-panels::page>
    <div class="max-w-lg">
        <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
            Your account requires a new password before you can continue. This is required for all
            accounts migrated from the previous system.
        </p>

        <form wire:submit="save">
            {{ $this->form }}

            <div class="mt-6">
                <x-filament::button type="submit">
                    Update password
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
