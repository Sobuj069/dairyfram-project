<x-filament-panels::page>
    @php($s = $this->getSummary())
    <div class="space-y-5">
        <div class="hollis-card flex flex-wrap items-end justify-between gap-4 p-4">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="hollis-mono-label block">{{ __('From') }}</label>
                    <input type="date" wire:model.live="from" class="mt-1 rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="hollis-mono-label block">{{ __('To') }}</label>
                    <input type="date" wire:model.live="to" class="mt-1 rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
            </div>
            <button type="button" wire:click="exportPdf" class="rounded-[10px] bg-[#1d4338] px-4 py-2 text-xs font-medium text-[#f6f8f6] shadow-sm hover:bg-[#16332c]">
                {{ __('Download PDF') }}
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="hollis-card p-5">
                <div class="hollis-mono-label">{{ __('Total Billed Sales') }}</div>
                <div class="hollis-kpi-val mt-2 text-[#1d4338] dark:text-emerald-400">৳{{ number_format($s['totalBilledSales'], 0) }}</div>
            </div>
            <div class="hollis-card hollis-kpi-alert p-5 pl-6">
                <div class="hollis-mono-label !text-[#bf3b2b]">{{ __('Total Farm Costs') }}</div>
                <div class="hollis-kpi-val mt-2 text-[#bf3b2b]">৳{{ number_format($s['totalCosts'], 0) }}</div>
            </div>
            <div class="hollis-card p-5">
                <div class="hollis-mono-label">{{ __('Net Accrual Profit') }}</div>
                <div class="hollis-kpi-val mt-2 {{ $s['netAccrualProfit'] >= 0 ? 'text-[#2c7a4b]' : 'text-[#bf3b2b]' }}">
                    ৳{{ number_format($s['netAccrualProfit'], 0) }}
                </div>
            </div>
            <div class="hollis-card p-5">
                <div class="hollis-mono-label">{{ __('Net Cashflow (IN - OUT)') }}</div>
                <div class="hollis-kpi-val mt-2 {{ $s['netCashflow'] >= 0 ? 'text-[#285446]' : 'text-[#bf3b2b]' }}">
                    ৳{{ number_format($s['netCashflow'], 0) }}
                </div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="hollis-card overflow-hidden">
                <div class="p-5 pb-3">
                    <h3 class="text-[15.5px] font-medium text-[#1a1d1b] dark:text-white">{{ __('Sales by Category') }}</h3>
                </div>
                <table class="w-full border-collapse text-sm">
                    <thead class="hollis-table-head text-left">
                        <tr>
                            <th class="py-2.5 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Category') }}</th>
                            <th class="px-2 py-2.5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Billed') }}</th>
                            <th class="py-2.5 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Collected') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                        @foreach(\App\Models\Sale::categories() as $key => $label)
                            @php($row = $s['salesByCategory']->get($key))
                            <tr class="hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]">
                                <td class="py-2.5 pl-5 pr-2">{{ $label }}</td>
                                <td class="hollis-tabular px-2 py-2.5 text-right">৳{{ number_format((float) ($row?->billed ?? 0), 2) }}</td>
                                <td class="hollis-tabular py-2.5 pl-2 pr-5 text-right">৳{{ number_format((float) ($row?->collected ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="hollis-card overflow-hidden">
                <div class="p-5 pb-3">
                    <h3 class="text-[15.5px] font-medium text-[#1a1d1b] dark:text-white">{{ __('Costs by Type') }}</h3>
                </div>
                <table class="w-full border-collapse text-sm">
                    <thead class="hollis-table-head text-left">
                        <tr>
                            <th class="py-2.5 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Cost Type') }}</th>
                            <th class="py-2.5 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                        @foreach(\App\Models\CostEntry::costTypes() as $key => $label)
                            <tr class="hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]">
                                <td class="py-2.5 pl-5 pr-2">{{ $label }}</td>
                                <td class="hollis-tabular py-2.5 pl-2 pr-5 text-right">৳{{ number_format((float) ($s['costByType'][$key] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hollis-card overflow-hidden">
            <div class="p-5 pb-3">
                <h3 class="text-[15.5px] font-medium text-[#1a1d1b] dark:text-white">{{ __('Animal Type Comparison') }}</h3>
            </div>
            <table class="w-full border-collapse text-sm">
                <thead class="hollis-table-head text-left">
                    <tr>
                        <th class="py-2.5 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Type') }}</th>
                        <th class="px-2 py-2.5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Costs') }}</th>
                        <th class="px-2 py-2.5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Milk/Egg Est. Value') }}</th>
                        <th class="px-2 py-2.5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Animal/Batch Sales') }}</th>
                        <th class="py-2.5 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Net Margin') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                    @foreach($s['typeBreakdown'] as $tb)
                        <tr class="hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]">
                            <td class="py-3 pl-5 pr-2 font-medium">{{ $tb['name'] }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#bf3b2b]">৳{{ number_format($tb['cost'], 2) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#285446]">৳{{ number_format($tb['production_value'], 2) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#2c7a4b]">৳{{ number_format($tb['direct_sales'], 2) }}</td>
                            <td class="hollis-tabular py-3 pl-2 pr-5 text-right font-semibold {{ $tb['net'] >= 0 ? 'text-[#2c7a4b]' : 'text-[#bf3b2b]' }}">৳{{ number_format($tb['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="hollis-card p-5">
                <h3 class="mb-3 text-[15.5px] font-medium">{{ __('Account Balances') }}</h3>
                <ul class="divide-y divide-[#1a1d1b]/10 text-sm dark:divide-white/10">
                    @foreach($s['accounts'] as $acc)
                        <li class="flex justify-between py-2.5"><span>{{ $acc['name'] }}</span><strong class="hollis-tabular">৳{{ number_format($acc['balance'], 2) }}</strong></li>
                    @endforeach
                </ul>
            </div>
            <div class="hollis-card p-5">
                <h3 class="mb-3 text-[15.5px] font-medium">{{ __('Receivables & Payables') }}</h3>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between"><span>{{ __('Customer Receivables') }}:</span><strong class="hollis-tabular text-[#d97706]">৳{{ number_format($s['totalReceivable'], 2) }}</strong></div>
                    <div class="flex justify-between"><span>{{ __('Supplier Payables') }}:</span><strong class="hollis-tabular text-[#bf3b2b]">৳{{ number_format($s['totalPayable'], 2) }}</strong></div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
