<x-filament-panels::page>
    <form wire:submit="save" class="hollis-card max-w-3xl space-y-4 p-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">{{ __('Farm Name') }}</label>
                <input type="text" wire:model="farm_name" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">{{ __('Tagline') }}</label>
                <input type="text" wire:model="tagline" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">{{ __('Phone') }}</label>
                <input type="text" wire:model="phone" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">{{ __('Email') }}</label>
                <input type="email" wire:model="email" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">{{ __('Default Milk Price (৳ / Litre)') }}</label>
                <input type="number" step="0.5" wire:model="default_milk_price" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">{{ __('Default Egg Price (৳ / Piece)') }}</label>
                <input type="number" step="0.5" wire:model="default_egg_price" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium">{{ __('Address') }}</label>
            <textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800"></textarea>
        </div>
        <button type="submit" class="rounded-[10px] bg-[#1d4338] px-4 py-2 text-xs font-medium text-[#f6f8f6] shadow-sm hover:bg-[#16332c]">
            {{ __('Save Settings') }}
        </button>
    </form>
</x-filament-panels::page>
