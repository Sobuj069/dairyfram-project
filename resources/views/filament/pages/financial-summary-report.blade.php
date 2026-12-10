<x-filament-panels::page>
    @php($s = $this->getSummary())
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">From</label>
                    <input type="date" wire:model.live="from" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">To</label>
                    <input type="date" wire:model.live="to" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                </div>
            </div>
            <button type="button" wire:click="exportPdf" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                Download PDF
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Total Billed Sales</div>
                <div class="mt-1 text-2xl font-bold text-emerald-600">৳{{ number_format($s['totalBilledSales'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Total Farm Costs</div>
                <div class="mt-1 text-2xl font-bold text-red-600">৳{{ number_format($s['totalCosts'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Net Accrual Profit</div>
                <div class="mt-1 text-2xl font-bold {{ $s['netAccrualProfit'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                    ৳{{ number_format($s['netAccrualProfit'], 2) }}
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs text-gray-500">Net Cashflow (IN - OUT)</div>
                <div class="mt-1 text-2xl font-bold {{ $s['netCashflow'] >= 0 ? 'text-sky-600' : 'text-red-600' }}">
                    ৳{{ number_format($s['netCashflow'], 2) }}
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">Sales by Category</h3>
                <table class="w-full text-sm">
                    <thead class="border-b text-left text-xs uppercase text-gray-500">
                        <tr><th class="py-2">Category</th><th class="py-2 text-right">Billed</th><th class="py-2 text-right">Collected</th></tr>
                    </thead>
                    <tbody class="divide-y dark:divide-white/10">
                        @foreach(\App\Models\Sale::categories() as $key => $label)
                            @php($row = $s['salesByCategory']->get($key))
                            <tr>
                                <td class="py-2">{{ $label }}</td>
                                <td class="py-2 text-right">৳{{ number_format((float) ($row?->billed ?? 0), 2) }}</td>
                                <td class="py-2 text-right">৳{{ number_format((float) ($row?->collected ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">Costs by Type</h3>
                <table class="w-full text-sm">
                    <thead class="border-b text-left text-xs uppercase text-gray-500">
                        <tr><th class="py-2">Cost Type</th><th class="py-2 text-right">Amount</th></tr>
                    </thead>
                    <tbody class="divide-y dark:divide-white/10">
                        @foreach(\App\Models\CostEntry::costTypes() as $key => $label)
                            <tr>
                                <td class="py-2">{{ $label }}</td>
                                <td class="py-2 text-right">৳{{ number_format((float) ($s['costByType'][$key] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <h3 class="mb-3 font-semibold">Animal Type Comparison (গরু vs ছাগল vs মুরগি vs হাঁস)</h3>
            <table class="w-full text-sm">
                <thead class="border-b text-left text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2">Type</th>
                        <th class="py-2 text-right">Costs</th>
                        <th class="py-2 text-right">Milk/Egg Est. Value</th>
                        <th class="py-2 text-right">Animal/Batch Sales</th>
                        <th class="py-2 text-right">Net Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-white/10">
                    @foreach($s['typeBreakdown'] as $tb)
                        <tr>
                            <td class="py-2 font-medium">{{ $tb['name'] }}</td>
                            <td class="py-2 text-right text-red-600">৳{{ number_format($tb['cost'], 2) }}</td>
                            <td class="py-2 text-right">৳{{ number_format($tb['production_value'], 2) }}</td>
                            <td class="py-2 text-right">৳{{ number_format($tb['direct_sales'], 2) }}</td>
                            <td class="py-2 text-right font-bold {{ $tb['net'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">৳{{ number_format($tb['net'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">Account Balances</h3>
                <ul class="divide-y text-sm dark:divide-white/10">
                    @foreach($s['accounts'] as $acc)
                        <li class="flex justify-between py-2"><span>{{ $acc['name'] }}</span><strong>৳{{ number_format($acc['balance'], 2) }}</strong></li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-3 font-semibold">Receivables & Payables</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span>Customer Receivables (পাওনা):</span><strong class="text-amber-600">৳{{ number_format($s['totalReceivable'], 2) }}</strong></div>
                    <div class="flex justify-between"><span>Supplier Payables (বাকি):</span><strong class="text-red-600">৳{{ number_format($s['totalPayable'], 2) }}</strong></div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
