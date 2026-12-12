<x-filament-panels::page>
    @php
        $s = $this->getSummary();
    @endphp
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div class="h-filters">
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('From') }}</label>
                    <input type="date" wire:model.live="from" class="h-input" />
                </div>
                <div>
                    <label class="h-mono-label" style="display:block">{{ __('To') }}</label>
                    <input type="date" wire:model.live="to" class="h-input" />
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" wire:click="exportXlsx" class="h-btn-primary" style="background:#5b8a7a">{{ __('Export Excel') }}</button>
                <button type="button" wire:click="exportPdf" class="h-btn-primary">{{ __('Download PDF') }}</button>
            </div>
        </div>

        <div class="h-kpi-grid">
            <div class="h-card h-kpi-card">
                <div class="h-mono-label">{{ __('Total Billed Sales') }}</div>
                <div class="h-kpi-val h-pos">৳{{ number_format($s['totalBilledSales'], 0) }}</div>
            </div>
            <div class="h-card h-kpi-card alert">
                <div class="h-mono-label danger">{{ __('Total Farm Costs') }}</div>
                <div class="h-kpi-val danger">৳{{ number_format($s['totalCosts'], 0) }}</div>
            </div>
            <div class="h-card h-kpi-card">
                <div class="h-mono-label">{{ __('Net Accrual Profit') }}</div>
                <div class="h-kpi-val {{ $s['netAccrualProfit'] >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($s['netAccrualProfit'], 0) }}</div>
            </div>
            <div class="h-card h-kpi-card">
                <div class="h-mono-label">{{ __('Net Cashflow (IN - OUT)') }}</div>
                <div class="h-kpi-val {{ $s['netCashflow'] >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($s['netCashflow'], 0) }}</div>
            </div>
        </div>

        <div class="h-row-1-1">
            <div class="h-card" style="overflow:hidden">
                <div class="h-card-pad" style="padding-bottom:12px">
                    <h3 class="h-card-title">{{ __('Sales by Category') }}</h3>
                </div>
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Category') }}</th>
                            <th class="h-right">{{ __('Billed') }}</th>
                            <th class="h-right">{{ __('Collected') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Models\Sale::categories() as $key => $label)
                            @php
                                $row = $s['salesByCategory']->get($key);
                            @endphp
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="h-right">৳{{ number_format((float) ($row?->billed ?? 0), 2) }}</td>
                                <td class="h-right">৳{{ number_format((float) ($row?->collected ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="h-card" style="overflow:hidden">
                <div class="h-card-pad" style="padding-bottom:12px">
                    <h3 class="h-card-title">{{ __('Costs by Type') }}</h3>
                </div>
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Cost Type') }}</th>
                            <th class="h-right">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Models\CostEntry::costTypes() as $key => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="h-right">৳{{ number_format((float) ($s['costByType'][$key] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-card-pad" style="padding-bottom:12px">
                <h3 class="h-card-title">{{ __('Animal Type Comparison') }}</h3>
            </div>
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Type') }}</th>
                            <th class="h-right">{{ __('Costs') }}</th>
                            <th class="h-right">{{ __('Milk/Egg Est. Value') }}</th>
                            <th class="h-right">{{ __('Animal/Batch Sales') }}</th>
                            <th class="h-right">{{ __('Net Margin') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($s['typeBreakdown'] as $tb)
                            <tr>
                                <td style="font-weight:500">{{ $tb['name'] }}</td>
                                <td class="h-right h-danger">৳{{ number_format($tb['cost'], 2) }}</td>
                                <td class="h-right" style="color:#285446">৳{{ number_format($tb['production_value'], 2) }}</td>
                                <td class="h-right h-pos">৳{{ number_format($tb['direct_sales'], 2) }}</td>
                                <td class="h-right {{ $tb['net'] >= 0 ? 'h-pos' : 'h-danger' }}">৳{{ number_format($tb['net'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="h-row-1-1">
            <div class="h-card h-card-pad">
                <h3 class="h-card-title">{{ __('Account Balances') }}</h3>
                <div class="h-account-list">
                    @foreach($s['accounts'] as $acc)
                        <div class="h-account-row">
                            <span class="h-account-name">{{ $acc['name'] }}</span>
                            <span class="h-account-bal">৳{{ number_format($acc['balance'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="h-card h-card-pad">
                <h3 class="h-card-title">{{ __('Receivables & Payables') }}</h3>
                <div class="h-account-list">
                    <div class="h-account-row">
                        <span class="h-account-name">{{ __('Customer Receivables') }}</span>
                        <span class="h-account-bal" style="color:#d97706">৳{{ number_format($s['totalReceivable'], 2) }}</span>
                    </div>
                    <div class="h-account-row">
                        <span class="h-account-name">{{ __('Supplier Payables') }}</span>
                        <span class="h-account-bal h-danger">৳{{ number_format($s['totalPayable'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
