<x-filament-panels::page>
    @php($s = $this->getSummary())
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('From') }}</label>
                    <input type="date" wire:model.live="from" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('To') }}</label>
                    <input type="date" wire:model.live="to" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
            </div>
            <button type="button" wire:click="exportPdf" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                {{ __('Download PDF') }}
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-emerald-200 border-t-4 border-t-emerald-500 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500">{{ __('Total Billed Sales') }}</div>
                <div class="mt-1 text-2xl font-bold text-emerald-600">৳{{ number_format($s['totalBilledSales'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 border-t-4 border-t-rose-500 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500">{{ __('Total Farm Costs') }}</div>
                <div class="mt-1 text-2xl font-bold text-rose-600">৳{{ number_format($s['totalCosts'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-amber-200 border-t-4 border-t-amber-500 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500">{{ __('Net Accrual Profit') }}</div>
                <div class="mt-1 text-2xl font-bold {{ $s['netAccrualProfit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    ৳{{ number_format($s['netAccrualProfit'], 2) }}
                </div>
            </div>
            <div class="rounded-xl border border-sky-200 border-t-4 border-t-sky-500 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500">{{ __('Net Cashflow (IN - OUT)') }}</div>
                <div class="mt-1 text-2xl font-bold {{ $s['netCashflow'] >= 0 ? 'text-sky-600' : 'text-rose-600' }}">
                    ৳{{ number_format($s['netCashflow'], 2) }}
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Sales by Category') }}</h3>
                <table class="w-full text-sm">
                    <thead class="border-b bg-emerald-50 text-left text-xs uppercase text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <tr><th class="px-2 py-2">{{ __('Category') }}</th><th class="px-2 py-2 text-right">{{ __('Billed') }}</th><th class="px-2 py-2 text-right">{{ __('Collected') }}</th></tr>
                    </thead>
                    <tbody class="divide-y dark:divide-white/10">
                        @foreach(\App\Models\Sale::categories() as $key => $label)
                            @php($row = $s['salesByCategory']->get($key))
                            <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-gray-900 dark:even:bg-white/[0.02]">
                                <td class="px-2 py-2">{{ $label }}</td>
                                <td class="px-2 py-2 text-right">৳{{ number_format((float) ($row?->billed ?? 0), 2) }}</td>
                                <td class="px-2 py-2 text-right">৳{{ number_format((float) ($row?->collected ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-rose-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold text-rose-700 dark:text-rose-400">{{ __('Costs by Type') }}</h3>
                <table class="w-full text-sm">
                    <thead class="border-b bg-rose-50 text-left text-xs uppercase text-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                        <tr><th class="px-2 py-2">{{ __('Cost Type') }}</th><th class="px-2 py-2 text-right">{{ __('Amount') }}</th></tr>
                    </thead>
                    <tbody class="divide-y dark:divide-white/10">
                        @foreach(\App\Models\CostEntry::costTypes() as $key => $label)
                            <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-gray-900 dark:even:bg-white/[0.02]">
                                <td class="px-2 py-2">{{ $label }}</td>
                                <td class="px-2 py-2 text-right">৳{{ number_format((float) ($s['costByType'][$key] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-sky-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 font-semibold text-sky-700 dark:text-sky-400">{{ __('Animal Type Comparison') }}</h3>
            <table class="w-full text-sm">
                <thead class="border-b bg-sky-50 text-left text-xs uppercase text-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                    <tr>
                        <th class="px-2 py-2">{{ __('Type') }}</th>
                        <th class="px-2 py-2 text-right">{{ __('Costs') }}</th>
                        <th class="px-2 py-2 text-right">{{ __('Milk/Egg Est. Value') }}</th>
                        <th class="px-2 py-2 text-right">{{ __('Animal/Batch Sales') }}</th>
                        <th class="px-2 py-2 text-right">{{ __('Net Margin') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-white/10">
                    @foreach($s['typeBreakdown'] as $tb)
                        <tr class="odd:bg-white even:bg-slate-50/70 dark:odd:bg-gray-900 dark:even:bg-white/[0.02]">
                            <td class="px-2 py-2 font-medium">{{ $tb['name'] }}</td>
                            <td class="px-2 py-2 text-right text-rose-600">৳{{ number_format($tb['cost'], 2) }}</td>
                            <td class="px-2 py-2 text-right text-sky-600">৳{{ number_format($tb['production_value'], 2) }}</td>
                            <td class="px-2 py-2 text-right text-emerald-600">৳{{ number_format($tb['direct_sales'], 2) }}</td>
                            <td class="px-2 py-2 text-right font-bold {{ $tb['net'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">৳{{ number_format($tb['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">{{ __('Account Balances') }}</h3>
                <ul class="divide-y text-sm dark:divide-white/10">
                    @foreach($s['accounts'] as $acc)
                        <li class="flex justify-between py-2"><span>{{ $acc['name'] }}</span><strong>৳{{ number_format($acc['balance'], 2) }}</strong></li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">{{ __('Receivables & Payables') }}</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span>{{ __('Customer Receivables') }}:</span><strong class="text-amber-600">৳{{ number_format($s['totalReceivable'], 2) }}</strong></div>
                    <div class="flex justify-between"><span>{{ __('Supplier Payables') }}:</span><strong class="text-rose-600">৳{{ number_format($s['totalPayable'], 2) }}</strong></div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
