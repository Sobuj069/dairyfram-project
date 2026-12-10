<x-filament-panels::page>
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div>
                <label class="h-mono-label" style="display:block">{{ __('Date') }}</label>
                <input type="date" wire:model.live="date" class="h-input" />
            </div>
            <button type="button" wire:click="save" class="h-btn-primary">{{ __('Save All Milk Records') }}</button>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Tag No.') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Morning (L)') }}</th>
                            <th>{{ __('Evening (L)') }}</th>
                            <th class="h-right">{{ __('Total (L)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $index => $row)
                            <tr class="{{ $row['withdrawal'] ? 'h-row-flag' : '' }}">
                                <td style="font-weight:600;color:#1d4338">{{ $row['tag_no'] }}</td>
                                <td>
                                    {{ $row['name'] }}
                                    @if($row['withdrawal'])
                                        <span class="h-open-pill" style="margin-left:6px">{{ __('Withdrawal!') }}</span>
                                    @endif
                                </td>
                                <td><span class="h-status muted">[{{ __(ucfirst($row['status'])) }}]</span></td>
                                <td>
                                    <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.morning_qty" class="h-input" style="width:110px;margin-top:0" />
                                </td>
                                <td>
                                    <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.evening_qty" class="h-input" style="width:110px;margin-top:0" />
                                </td>
                                <td class="h-right" style="font-weight:600">
                                    {{ number_format((float) $row['morning_qty'] + (float) $row['evening_qty'], 2) }} L
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No milking animals found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
