<x-filament-panels::page>
    @php
        $rows = $this->getRows();
    @endphp
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div class="h-filters">
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Animal Type') }}</label>
                    <select wire:model.live="animalTypeId" class="h-select">
                        <option value="">{{ __('All Batch Types') }}</option>
                        @foreach($this->getBatchTypes() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Status') }}</label>
                    <select wire:model.live="status" class="h-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach($this->getStatuses() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" wire:click="exportCsv" class="h-btn-primary" style="background:#5b8a7a">{{ __('Export CSV') }}</button>
                <button type="button" wire:click="exportXlsx" class="h-btn-primary">{{ __('Export Excel') }}</button>
            </div>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Batch No') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="h-right">{{ __('Start') }}</th>
                            <th class="h-right">{{ __('Alive') }}</th>
                            <th class="h-right">{{ __('Mort. %') }}</th>
                            <th class="h-right">{{ __('FCR') }}</th>
                            <th class="h-right">{{ __('Total Cost') }}</th>
                            <th class="h-right">{{ __('Eggs') }}</th>
                            <th class="h-right">{{ __('Egg Income') }}</th>
                            <th class="h-right">{{ __('Sales') }}</th>
                            <th class="h-right">{{ __('Net P&L') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $r['batch_no'] }}</td>
                                <td>{{ $r['name'] }}</td>
                                <td>{{ $r['type'] }}</td>
                                <td class="h-right">{{ $r['initial_qty'] }}</td>
                                <td class="h-right">{{ $r['current_qty'] }}</td>
                                <td class="h-right h-danger">{{ $r['mortality_rate'] }}%</td>
                                <td class="h-right">{{ $r['fcr'] ?? '-' }}</td>
                                <td class="h-right h-danger">৳{{ number_format($r['total_cost'], 0) }}</td>
                                <td class="h-right">{{ number_format($r['eggs']) }}</td>
                                <td class="h-right" style="color:#285446">৳{{ number_format($r['egg_income'], 0) }}</td>
                                <td class="h-right h-pos">৳{{ number_format($r['sale_income'], 0) }}</td>
                                <td class="h-right {{ $r['net_profit'] >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($r['net_profit'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="12" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No batches found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
