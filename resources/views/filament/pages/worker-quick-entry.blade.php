<x-filament-panels::page>
    @php
        $targets = $this->getFeedTargets();
        $feedItems = $this->getFeedItems();
    @endphp

    <div class="h-stack" x-data="{ installPrompt: null }" x-on:beforeinstallprompt.window="$event.preventDefault(); installPrompt = $event">
        <div class="h-card h-toolbar" style="flex-wrap:wrap;gap:10px">
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" wire:click="setTab('milk')"
                        class="{{ $tab === 'milk' ? 'h-btn-primary' : 'h-input' }}"
                        style="margin-top:0;padding:8px 14px;cursor:pointer">
                    {{ __('Daily Milk Entry') }}
                </button>
                <button type="button" wire:click="setTab('feed')"
                        class="{{ $tab === 'feed' ? 'h-btn-primary' : 'h-input' }}"
                        style="margin-top:0;padding:8px 14px;cursor:pointer">
                    {{ __('Daily Feed Entry') }}
                </button>
                <a href="{{ \App\Filament\Pages\QrTagScanner::getUrl() }}"
                   class="h-input"
                   style="margin-top:0;padding:8px 14px;text-decoration:none;display:inline-flex;align-items:center">
                    {{ __('Scan QR Tag') }}
                </a>
                <button type="button" x-show="installPrompt" x-cloak
                        x-on:click="installPrompt.prompt(); installPrompt = null"
                        class="h-btn-primary" style="margin-top:0;padding:8px 14px;background:#0f766e">
                    {{ __('Install App') }}
                </button>
            </div>
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Date') }}</label>
                <input type="date" wire:model.live="date" class="h-input" />
            </div>
        </div>

        @if ($tab === 'milk')
            <div class="h-stack" style="gap:10px">
                @forelse ($milkRows as $index => $row)
                    <div class="h-card h-card-pad" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
                        <div style="min-width:160px">
                            <div style="font-weight:700;font-size:16px;color:#1d4338">{{ $row['tag_no'] }}</div>
                            <div style="font-size:13px;color:var(--h-ink-2)">
                                {{ $row['name'] }}
                                @if ($row['withdrawal'])
                                    <span class="h-open-pill" style="margin-left:6px">{{ __('Withdrawal!') }}</span>
                                @endif
                            </div>
                        </div>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                            <div>
                                <label class="h-mono-label" style="display:block">{{ __('Morning (L)') }}</label>
                                <input type="number" step="0.1" min="0" inputmode="decimal"
                                       wire:model.defer="milkRows.{{ $index }}.morning_qty"
                                       class="h-input" style="width:110px;padding:10px;font-size:16px" />
                            </div>
                            <div>
                                <label class="h-mono-label" style="display:block">{{ __('Evening (L)') }}</label>
                                <input type="number" step="0.1" min="0" inputmode="decimal"
                                       wire:model.defer="milkRows.{{ $index }}.evening_qty"
                                       class="h-input" style="width:110px;padding:10px;font-size:16px" />
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="h-card h-card-pad" style="text-align:center;color:var(--h-ink-3)">
                        {{ __('No milking animals found.') }}
                    </div>
                @endforelse

                @if (! empty($milkRows))
                    <div>
                        <button type="button" wire:click="saveMilk" class="h-btn-primary" style="width:100%;padding:12px;font-size:15px">
                            {{ __('Save All Milk Records') }}
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @if ($tab === 'feed')
            <form wire:submit="saveFeed" class="h-card h-card-pad" style="max-width:640px">
                <div class="h-form-grid">
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Target Type') }}</label>
                        <select wire:model.live="feedTargetType" class="h-select" style="width:100%">
                            <option value="shed">{{ __('Shed (Split Across Shed)') }}</option>
                            <option value="batch">{{ __('Batch (Poultry / Duck)') }}</option>
                            <option value="animal">{{ __('Animal (Specific)') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Feed To') }}</label>
                        <select wire:model="feedTargetId" required class="h-select" style="width:100%">
                            <option value="">-- {{ __('Select') }} --</option>
                            @foreach ($targets as $t)
                                <option value="{{ $t['id'] }}">{{ $t['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Feed Item') }}</label>
                        <select wire:model="feedItemId" required class="h-select" style="width:100%">
                            <option value="">-- {{ __('Select') }} --</option>
                            @foreach ($feedItems as $item)
                                <option value="{{ $item->id }}">
                                    {{ $item->name }} ({{ number_format((float) $item->current_stock, 1) }} {{ $item->unit?->short_name ?? 'kg' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Quantity') }}</label>
                        <input type="number" step="0.01" min="0.01" inputmode="decimal" wire:model="feedQty" required class="h-input" style="width:100%" />
                    </div>
                </div>
                <div style="margin-top:12px">
                    <label class="h-mono-label" style="display:block">{{ __('Notes') }}</label>
                    <input type="text" wire:model="feedNotes" class="h-input" style="width:100%" />
                </div>
                <div style="margin-top:16px">
                    <button type="submit" class="h-btn-primary" style="width:100%;padding:12px;font-size:15px">
                        {{ __('Record Feed Consumption') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>
