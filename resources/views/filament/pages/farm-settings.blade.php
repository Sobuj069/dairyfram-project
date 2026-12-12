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

        <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--h-line)">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:700">{{ __('SMS Gateway Settings') }}</h3>
            <div class="h-form-grid">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                    <input type="checkbox" wire:model="sms_enabled" />
                    <span>{{ __('Enable SMS Notifications') }}</span>
                </label>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('SMS Driver') }}</label>
                    <select wire:model="sms_driver" class="h-select" style="width:100%">
                        @foreach (\App\Services\SmsService::drivers() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Gateway Webhook URL') }}</label>
                    <input type="url" wire:model="sms_api_url" placeholder="https://sms-gateway.example/send" class="h-input" style="width:100%" />
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('API Key / Token') }}</label>
                    <input type="password" wire:model="sms_api_key" class="h-input" style="width:100%" />
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Sender ID') }}</label>
                    <input type="text" wire:model="sms_sender_id" placeholder="DairyFarm" class="h-input" style="width:100%" />
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;justify-content:center">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                        <input type="checkbox" wire:model="sms_send_on_milk_bill" />
                        <span>{{ __('Auto SMS on Monthly Milk Bills') }}</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                        <input type="checkbox" wire:model="sms_send_on_reminders" />
                        <span>{{ __('Auto SMS on Daily Reminders') }}</span>
                    </label>
                </div>
            </div>
        </div>

        <div style="margin-top:16px">
            <button type="submit" class="h-btn-primary">{{ __('Save Settings') }}</button>
        </div>
    </form>
</x-filament-panels::page>
