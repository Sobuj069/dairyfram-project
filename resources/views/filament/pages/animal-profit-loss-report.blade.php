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
                        <option value="">{{ __('All Types') }}</option>
                        @foreach($this->getAnimalTypes() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Status') }}</label>
                    <select wire:model.live="status" class="h-select">
                        <option value="">{{ __('All Statuses') }}</option>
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
                            <th>{{ __('Tag') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="h-right">{{ __('Purchase') }}</th>
                            <th class="h-right">{{ __('Feed') }}</th>
                            <th class="h-right">{{ __('Health') }}</th>
                            <th class="h-right">{{ __('Breed/Overhead') }}</th>
                            <th class="h-right">{{ __('Total Cost') }}</th>
                            <th class="h-right">{{ __('Milk (L)') }}</th>
                            <th class="h-right">{{ __('Milk Income') }}</th>
                            <th class="h-right">{{ __('Sale Income') }}</th>
                            <th class="h-right">{{ __('Net P&L') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $r['tag_no'] }}</td>
                                <td>{{ $r['name'] }}</td>
                                <td>{{ $r['type'] }}</td>
                                <td><span class="h-status muted">[{{ __(ucfirst($r['status'])) }}]</span></td>
                                <td class="h-right">৳{{ number_format($r['purchase'], 0) }}</td>
                                <td class="h-right">৳{{ number_format($r['feed'], 0) }}</td>
                                <td class="h-right">৳{{ number_format($r['health'], 0) }}</td>
                                <td class="h-right">৳{{ number_format($r['breeding'] + $r['overhead'], 0) }}</td>
                                <td class="h-right h-danger">৳{{ number_format($r['total_cost'], 0) }}</td>
                                <td class="h-right">{{ number_format($r['milk_litres'], 1) }}</td>
                                <td class="h-right" style="color:#285446">৳{{ number_format($r['milk_income'], 0) }}</td>
                                <td class="h-right h-pos">৳{{ number_format($r['sale_income'], 0) }}</td>
                                <td class="h-right {{ $r['net_profit'] >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($r['net_profit'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="13" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No animal records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if($rows->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="8" class="h-right h-mono-label">{{ __('TOTAL:') }}</td>
                                <td class="h-right h-danger">৳{{ number_format($rows->sum('total_cost'), 0) }}</td>
                                <td class="h-right">{{ number_format($rows->sum('milk_litres'), 1) }}</td>
                                <td class="h-right" style="color:#285446">৳{{ number_format($rows->sum('milk_income'), 0) }}</td>
                                <td class="h-right h-pos">৳{{ number_format($rows->sum('sale_income'), 0) }}</td>
                                @php
                                    $net = $rows->sum('net_profit');
                                @endphp
                                <td class="h-right {{ $net >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($net, 0) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
