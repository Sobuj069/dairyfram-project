<x-filament-panels::page>
    <form wire:submit="save" class="h-card h-card-pad" style="max-width:760px">
        <div class="h-form-grid">
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Farm Name') }}</label>
                <input type="text" wire:model="farm_name" required class="h-input" style="width:100%" />
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Tagline') }}</label>
                <input type="text" wire:model="tagline" class="h-input" style="width:100%" />
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Phone') }}</label>
                <input type="text" wire:model="phone" class="h-input" style="width:100%" />
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Email') }}</label>
                <input type="email" wire:model="email" class="h-input" style="width:100%" />
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Default Milk Price (৳ / Litre)') }}</label>
                <input type="number" step="0.5" wire:model="default_milk_price" required class="h-input" style="width:100%" />
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Default Egg Price (৳ / Piece)') }}</label>
                <input type="number" step="0.5" wire:model="default_egg_price" required class="h-input" style="width:100%" />
            </div>
        </div>
        <div style="margin-top:14px">
            <label class="h-mono-label" style="display:block">{{ __('Address') }}</label>
            <textarea wire:model="address" rows="2" class="h-input" style="width:100%"></textarea>
        </div>
        <div style="margin-top:16px">
            <button type="submit" class="h-btn-primary">{{ __('Save Settings') }}</button>
        </div>
    </form>
</x-filament-panels::page>
