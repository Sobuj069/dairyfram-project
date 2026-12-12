<x-filament-panels::page>
    @php
        $sheet = $this->getCurrentSheet();
        $history = $this->getHistory();
    @endphp
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div class="h-filters">
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Month') }}</label>
                    <select wire:model.live="month" class="h-select">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Year') }}</label>
                    <input type="number" wire:model.live="year" class="h-input" style="width:110px" />
                </div>
                @if ($sheet && $sheet->status === 'draft')
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Paid From Account') }}</label>
                        <select wire:model="accountId" class="h-select">
                            @foreach ($this->getAccounts() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="h-mono-label" style="display:block">{{ __('Payment Date') }}</label>
                        <input type="date" wire:model="paymentDate" class="h-input" />
                    </div>
                @endif
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                @if (! $sheet || $sheet->status === 'draft')
                    <button type="button" wire:click="generateDraft" class="h-btn-primary">{{ __('Generate / Refresh Draft') }}</button>
                @endif
                @if ($sheet && $sheet->status === 'draft')
                    <button type="button" wire:click="saveAdjustments" class="h-btn-primary" style="background:#5b8a7a">{{ __('Save Adjustments') }}</button>
                    <button type="button" wire:click="paySheet" class="h-btn-primary" style="background:#16332c">{{ __('Approve & Pay Sheet') }}</button>
                @endif
                @if ($sheet)
                    <button type="button" wire:click="exportXlsx" class="h-btn-primary" style="background:#285446">{{ __('Export Excel') }}</button>
                @endif
            </div>
        </div>

        <div class="h-card" style="overflow:hidden">
            @if ($sheet)
                <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);display:flex;justify-content:space-between;align-items:center">
                    <span style="font-weight:600">{{ date('F', mktime(0, 0, 0, $sheet->month, 1)) }} {{ $sheet->year }}</span>
                    <span class="h-status {{ $sheet->status === 'paid' ? 'pos' : 'muted' }}">[{{ __(ucfirst($sheet->status)) }}]</span>
                </div>
            @endif
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Employee') }}</th>
                            <th>{{ __('Designation') }}</th>
                            <th class="h-right">{{ __('Present') }}</th>
                            <th class="h-right">{{ __('Half Day') }}</th>
                            <th class="h-right">{{ __('Absent') }}</th>
                            <th class="h-right">{{ __('Base Salary') }}</th>
                            <th class="h-right">{{ __('Bonus') }}</th>
                            <th class="h-right">{{ __('Deduction') }}</th>
                            <th class="h-right">{{ __('Advance Ded.') }}</th>
                            <th class="h-right">{{ __('Net Payable') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $index => $row)
                            @php
                                $net = max(0, (float) $row['base_salary'] + (float) $row['bonus'] - (float) $row['deduction'] - (float) $row['advance_deduction']);
                            @endphp
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $row['employee_name'] }}</td>
                                <td>{{ $row['designation'] }}</td>
                                <td class="h-right">{{ $row['present_days'] }}</td>
                                <td class="h-right">{{ $row['half_days'] }}</td>
                                <td class="h-right">{{ $row['absent_days'] }}</td>
                                <td class="h-right">৳{{ number_format($row['base_salary'], 2) }}</td>
                                <td class="h-right">
                                    @if ($sheet?->status === 'draft')
                                        <input type="number" step="10" min="0" wire:model.defer="items.{{ $index }}.bonus" class="h-input" style="width:90px;margin-top:0;text-align:right" />
                                    @else
                                        ৳{{ number_format((float) $row['bonus'], 2) }}
                                    @endif
                                </td>
                                <td class="h-right">
                                    @if ($sheet?->status === 'draft')
                                        <input type="number" step="10" min="0" wire:model.defer="items.{{ $index }}.deduction" class="h-input" style="width:90px;margin-top:0;text-align:right" />
                                    @else
                                        ৳{{ number_format((float) $row['deduction'], 2) }}
                                    @endif
                                </td>
                                <td class="h-right">
                                    @if ($sheet?->status === 'draft')
                                        <input type="number" step="10" min="0" wire:model.defer="items.{{ $index }}.advance_deduction" class="h-input" style="width:90px;margin-top:0;text-align:right" />
                                    @else
                                        ৳{{ number_format((float) $row['advance_deduction'], 2) }}
                                    @endif
                                </td>
                                <td class="h-right" style="font-weight:600">৳{{ number_format($net, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('Click "Generate / Refresh Draft" to build the salary sheet for this month.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($history->isNotEmpty())
            <div class="h-card" style="overflow:hidden">
                <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);font-weight:600">{{ __('Recent Salary Sheets') }}</div>
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Month') }}</th>
                                <th>{{ __('Year') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="h-right">{{ __('Base Salary') }}</th>
                                <th class="h-right">{{ __('Bonus') }}</th>
                                <th class="h-right">{{ __('Deduction') }}</th>
                                <th class="h-right">{{ __('Net Payable') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $h)
                                <tr>
                                    <td>{{ date('F', mktime(0, 0, 0, $h->month, 1)) }}</td>
                                    <td>{{ $h->year }}</td>
                                    <td><span class="h-status {{ $h->status === 'paid' ? 'pos' : 'muted' }}">[{{ __(ucfirst($h->status)) }}]</span></td>
                                    <td class="h-right">৳{{ number_format((float) $h->total_base, 2) }}</td>
                                    <td class="h-right">৳{{ number_format((float) $h->total_bonus, 2) }}</td>
                                    <td class="h-right">৳{{ number_format((float) $h->total_deduction, 2) }}</td>
                                    <td class="h-right" style="font-weight:600">৳{{ number_format((float) $h->total_net, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
