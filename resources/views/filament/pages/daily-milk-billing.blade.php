<x-filament-panels::page>
    @php
        $unbilled = $this->getUnbilledSummary();
        $bills = $this->getGeneratedBills();
    @endphp
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div class="h-filters">
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Delivery Date') }}</label>
                    <input type="date" wire:model.live="date" class="h-input" />
                </div>
                <label style="display:flex;align-items:center;gap:6px;margin-top:18px;font-size:13px;cursor:pointer">
                    <input type="checkbox" wire:model.live="showAllCustomers" />
                    <span>{{ __('Show all active customers') }}</span>
                </label>
            </div>
            <button type="button" wire:click="saveDeliveries" class="h-btn-primary">{{ __('Save Daily Deliveries') }}</button>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Customer') }}</th>
                            <th>{{ __('Phone') }}</th>
                            <th>{{ __('Morning (L)') }}</th>
                            <th>{{ __('Evening (L)') }}</th>
                            <th>{{ __('Rate / L') }}</th>
                            <th class="h-right">{{ __('Total (L)') }}</th>
                            <th class="h-right">{{ __('Amount') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $index => $row)
                            @php
                                $qty = (float) $row['morning_qty'] + (float) $row['evening_qty'];
                                $amt = $qty * (float) $row['rate_per_litre'];
                            @endphp
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $row['name'] }}</td>
                                <td>{{ $row['phone'] }}</td>
                                <td>
                                    <input type="number" step="0.1" min="0" @disabled($row['billed']) wire:model.defer="rows.{{ $index }}.morning_qty" class="h-input" style="width:95px;margin-top:0" />
                                </td>
                                <td>
                                    <input type="number" step="0.1" min="0" @disabled($row['billed']) wire:model.defer="rows.{{ $index }}.evening_qty" class="h-input" style="width:95px;margin-top:0" />
                                </td>
                                <td>
                                    <input type="number" step="0.5" min="0" @disabled($row['billed']) wire:model.defer="rows.{{ $index }}.rate_per_litre" class="h-input" style="width:95px;margin-top:0" />
                                </td>
                                <td class="h-right">{{ number_format($qty, 2) }} L</td>
                                <td class="h-right">৳{{ number_format($amt, 2) }}</td>
                                <td>
                                    <span class="h-status {{ $row['billed'] ? 'pos' : 'muted' }}">
                                        {{ $row['billed'] ? __('Billed') : __('Unbilled') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No customers found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="h-card h-toolbar">
            <div class="h-filters">
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('Billing Month') }}</label>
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
            </div>
            <button type="button" wire:click="generateAllBills" class="h-btn-primary">{{ __('Generate All Monthly Bills') }}</button>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Daily Milk Buyer') }}</th>
                            <th>{{ __('Phone') }}</th>
                            <th class="h-right">{{ __('Days') }}</th>
                            <th class="h-right">{{ __('Total (L)') }}</th>
                            <th class="h-right">{{ __('Avg Rate') }}</th>
                            <th class="h-right">{{ __('Bill Total') }}</th>
                            <th class="h-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unbilled as $item)
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $item['customer_name'] }}</td>
                                <td>{{ $item['customer_phone'] }}</td>
                                <td class="h-right">{{ $item['days'] }}</td>
                                <td class="h-right">{{ number_format($item['total_qty'], 2) }} L</td>
                                <td class="h-right">৳{{ number_format($item['avg_rate'], 2) }}</td>
                                <td class="h-right" style="font-weight:600">৳{{ number_format($item['total_amount'], 2) }}</td>
                                <td class="h-right">
                                    <button type="button" wire:click="generateCustomerBill({{ $item['customer_id'] }})" class="h-btn-primary" style="padding:4px 10px;font-size:12px">
                                        {{ __('Generate Bill') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No unbilled milk deliveries for this month.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($bills->isNotEmpty())
            <div class="h-card" style="overflow:hidden">
                <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);font-weight:600">{{ __('Generated Monthly Milk Invoices') }}</div>
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice No.') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th class="h-right">{{ __('Total') }}</th>
                                <th class="h-right">{{ __('Paid') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="h-right">{{ __('Invoice PDF') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bills as $sale)
                                <tr>
                                    <td style="font-weight:600">{{ $sale->invoice_no }}</td>
                                    <td>{{ $sale->sale_date->format('d M Y') }}</td>
                                    <td>{{ $sale->customer?->name ?? '-' }}</td>
                                    <td class="h-right">৳{{ number_format((float) $sale->total_amount, 2) }}</td>
                                    <td class="h-right">৳{{ number_format((float) $sale->paid_amount, 2) }}</td>
                                    <td><span class="h-status muted">[{{ __(ucfirst($sale->payment_status)) }}]</span></td>
                                    <td class="h-right">
                                        <button type="button" wire:click="sendInvoiceSms({{ $sale->id }})" class="h-btn-primary" style="padding:3px 9px;font-size:12px;margin-right:8px">{{ __('Send SMS') }}</button>
                                        <a href="{{ route('sales.invoice', $sale) }}" target="_blank" style="color:#285446;font-weight:600">{{ __('Download PDF') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
