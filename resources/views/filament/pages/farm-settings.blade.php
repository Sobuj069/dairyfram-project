<x-filament-panels::page>
    <form wire:submit="save" class="max-w-3xl space-y-4 rounded-xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">Farm Name</label>
                <input type="text" wire:model="farm_name" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">Tagline</label>
                <input type="text" wire:model="tagline" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">Phone</label>
                <input type="text" wire:model="phone" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input type="email" wire:model="email" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">Default Milk Price (৳ / Litre)</label>
                <input type="number" step="0.5" wire:model="default_milk_price" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <div>
                <label class="block text-sm font-medium">Default Egg Price (৳ / Piece)</label>
                <input type="number" step="0.5" wire:model="default_egg_price" required class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium">Address</label>
            <textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800"></textarea>
        </div>
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
            Save Settings
        </button>
    </form>
</x-filament-panels::page>
