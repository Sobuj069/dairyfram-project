<x-filament-panels::page>
    @php
        $d = $this->getDashboardData();
        $totalHead = $scope === 'individual'
            ? $d['livingAnimals']
            : ($scope === 'batch' ? $d['runningBirds'] : ($d['livingAnimals'] + $d['runningBirds']));

        // Sparkline SVG coordinates
        $pts = $d['milkTrend'];
        $maxM = max(1, max($pts ?: [1]));
        $poly = collect($pts)->values()->map(function ($val, $idx) use ($maxM, $pts) {
            $x = count($pts) > 1 ? round(($idx / (count($pts) - 1)) * 116 + 2, 1) : 60;
            $y = round(30 - (($val / $maxM) * 24), 1);
            return "{$x},{$y}";
        })->implode(' ');

        $totalFlow = max(1, $d['monthIn'] + $d['monthOut']);
        $inPct = round(($d['monthIn'] / $totalFlow) * 100, 1);
        $outPct = round(100 - $inPct, 1);
        $pineColors = ['#1d4338', '#5b8a7a', '#9fbcb1', '#c7d8d0'];
    @endphp

    <div class="space-y-4">
        {{-- Hero Header Row --}}
        <div class="flex flex-wrap items-end justify-between gap-4 pb-1">
            <div>
                <h1 class="text-3xl font-medium tracking-tight text-[#1a1d1b] dark:text-white">
                    {{ __('Farm Overview') }}
                </h1>
                <p class="mt-1 text-sm text-[#4b514d] dark:text-gray-300">
                    {{ __('Operations look steady.') }}
                    @if($d['alertCount'] > 0)
                        <span class="font-medium text-[#bf3b2b]">
                            {{ $d['alertCount'] }} {{ __('items need attention') }}
                        </span>
                        — {{ __('check alerts, due vaccines or unpaid invoices.') }}
                    @else
                        {{ __('All herds, flocks and stock levels are healthy.') }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Scope Segmented Control --}}
                <div class="inline-flex rounded-[10px] border border-[#1a1d1b]/10 bg-[#f6f6f3] p-0.5 text-xs dark:border-white/10 dark:bg-gray-800">
                    @foreach(['all' => __('All'), 'individual' => __('Cow') . ' / ' . __('Goat'), 'batch' => __('Poultry & Ducks')] as $key => $label)
                        <button type="button" wire:click="setScope('{{ $key }}')"
                            class="rounded-[8px] px-3 py-1.5 font-medium transition {{ $scope === $key ? 'bg-[#fdfdfb] text-[#1a1d1b] shadow-sm dark:bg-gray-700 dark:text-white' : 'text-[#4b514d] hover:text-[#1a1d1b] dark:text-gray-300' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] px-3 py-1.5 text-xs font-medium text-[#1a1d1b] dark:border-white/10 dark:bg-gray-800 dark:text-gray-200">
                    {{ now()->format('M Y') }}
                </div>

                <a href="{{ \App\Filament\Pages\QuickMilkEntry::getUrl() }}"
                   class="inline-flex items-center gap-1.5 rounded-[10px] bg-[#1d4338] px-4 py-2 text-xs font-medium text-[#f6f8f6] shadow-sm transition hover:bg-[#16332c]">
                    {{ __('Quick Bulk Milk Entry') }} &rsaquo;
                </a>
            </div>
        </div>

        {{-- Row 1: 4-Column KPI Strip --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- KPI 1: Livestock & Poultry --}}
            <div class="hollis-card flex flex-col justify-between p-5">
                <div class="hollis-mono-label">{{ __('Livestock') }}</div>
                <div class="hollis-kpi-val mt-2 text-[#1a1d1b] dark:text-white">
                    {{ number_format($totalHead) }}
                </div>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#2c7a4b] dark:text-emerald-400">
                        {{ $d['livingAnimals'] }} {{ __('Cow') }}/{{ __('Goat') }} · {{ number_format($d['runningBirds']) }} {{ __('Poultry & Ducks') }}
                    </span>
                    <svg width="88" height="28" viewBox="0 0 120 32" class="shrink-0">
                        <polyline fill="none" stroke="#285446" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" points="{{ $poly }}" />
                    </svg>
                </div>
            </div>

            {{-- KPI 2: Today's Production --}}
            <div class="hollis-card flex flex-col justify-between p-5">
                <div class="hollis-mono-label">{{ __("Today's Milk") }} &amp; {{ __('Eggs') }}</div>
                <div class="hollis-kpi-val mt-2 text-[#1a1d1b] dark:text-white">
                    {{ number_format($d['todayMilk'], 1) }}<span class="ml-1 text-lg text-[#7b817d]">L</span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <span class="text-xs text-[#4b514d] dark:text-gray-300">
                        {{ __("Today's Eggs") }}: <strong class="text-[#1a1d1b] dark:text-white">{{ number_format($d['todayEggs']) }}</strong> {{ __('pcs') }}
                    </span>
                    <div class="grid w-24 grid-cols-12 gap-0.5">
                        @php
                            $ticks = min(12, max(1, (int) ceil(($d['todayMilk'] > 0 ? 7 : 2))));
                        @endphp
                        @for($t = 1; $t <= 12; $t++)
                            <span class="h-3.5 rounded-[1px] {{ $t <= $ticks ? 'bg-[#1d4338]' : 'bg-[#1a1d1b]/15 dark:bg-white/15' }}"></span>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- KPI 3: Month Cashflow --}}
            <div class="hollis-card flex flex-col justify-between p-5">
                <div class="hollis-mono-label">{{ __('This Month Net Cashflow') }}</div>
                <div class="hollis-kpi-val mt-2 {{ $d['netCashflow'] >= 0 ? 'text-[#1a1d1b] dark:text-white' : 'text-[#bf3b2b]' }}">
                    ৳{{ number_format($d['netCashflow'], 0) }}
                </div>
                <div class="mt-3">
                    <div class="flex h-1.5 w-full gap-0.5 overflow-hidden rounded">
                        <div class="bg-[#1d4338]" style="width: {{ $inPct }}%"></div>
                        <div class="bg-[#9fbcb1]" style="width: {{ $outPct }}%"></div>
                    </div>
                    <div class="mt-2 text-xs text-[#4b514d] dark:text-gray-300">
                        {{ __('IN') }}: ৳{{ number_format($d['monthIn'], 0) }} · {{ __('OUT') }}: ৳{{ number_format($d['monthOut'], 0) }}
                    </div>
                </div>
            </div>

            {{-- KPI 4: Attention / Unpaid --}}
            <div class="hollis-card hollis-kpi-alert flex flex-col justify-between p-5 pl-6">
                <div class="hollis-mono-label !text-[#bf3b2b]">{{ __('Customer Receivables') }} / {{ __('Alert At') }}</div>
                <div class="hollis-kpi-val mt-2 text-[#bf3b2b]">
                    @if($d['canSeeFinance'] && $d['unpaidSalesTotal'] > 0)
                        ৳{{ number_format($d['unpaidSalesTotal'], 0) }}
                    @else
                        {{ $d['alertCount'] }}
                    @endif
                </div>
                <div class="mt-4 text-xs text-[#4b514d] dark:text-gray-300">
                    {{ $d['unpaidSalesCount'] }} {{ __('Unpaid') }} · {{ $d['dueVaccinations']->count() }} {{ __('Due Vaccinations') }} · {{ $d['lowStockItems']->count() }} {{ __('Low Stock Items') }}
                </div>
            </div>
        </div>

        {{-- Row 2: Cash Movement Chart (2.15fr) + Account Balances (1fr) --}}
        <div class="grid gap-4 lg:grid-cols-12">
            {{-- Cash Movement Card --}}
            <div class="hollis-card flex flex-col justify-between p-5 lg:col-span-8">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-[15.5px] font-medium tracking-tight text-[#1a1d1b] dark:text-white">
                            {{ __('Monthly Cash IN vs OUT (Last 6 Months)') }}
                        </h3>
                        <p class="text-xs text-[#7b817d]">{{ __('All active farm accounts in BDT') }}</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-[#4b514d] dark:text-gray-300">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-[3px] bg-[#1d4338]"></span> {{ __('IN') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-[3px] bg-[#d8dad6] dark:bg-gray-600"></span> {{ __('OUT') }}
                        </span>
                    </div>
                </div>

                {{-- Bar Chart --}}
                <div class="mt-5 grid h-52 grid-cols-6 items-end gap-4 border-b border-[#1a1d1b]/10 pb-2 pt-4 dark:border-white/10">
                    @foreach($d['months'] as $m)
                        @php
                            $inH = max(4, (int) round(($m['in'] / $d['maxBar']) * 155));
                            $outH = max(4, (int) round(($m['out'] / $d['maxBar']) * 155));
                        @endphp
                        <div class="flex flex-col items-center gap-2">
                            <div class="flex items-end gap-1.5">
                                <div title="{{ __('IN') }}: ৳{{ number_format($m['in'], 0) }}"
                                     class="w-5 rounded-t-[5px] bg-gradient-to-b from-[#5b8a7a] to-[#1d4338] sm:w-6"
                                     style="height: {{ $inH }}px"></div>
                                <div title="{{ __('OUT') }}: ৳{{ number_format($m['out'], 0) }}"
                                     class="w-5 rounded-t-[5px] bg-[#d8dad6] dark:bg-gray-600 sm:w-6"
                                     style="height: {{ $outH }}px"></div>
                            </div>
                            <span class="text-[11px] {{ $m['current'] ? 'font-semibold text-[#1a1d1b] dark:text-white' : 'text-[#7b817d]' }}">
                                {{ $m['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Summary Strip --}}
                <div class="mt-4 grid grid-cols-3 gap-4 pt-1">
                    <div>
                        <div class="hollis-mono-label">{{ __('IN') }} · {{ now()->format('M') }}</div>
                        <div class="hollis-tabular mt-1 text-xl font-light text-[#1a1d1b] dark:text-white">
                            ৳{{ number_format($d['monthIn'], 0) }}
                        </div>
                    </div>
                    <div>
                        <div class="hollis-mono-label">{{ __('OUT') }} · {{ now()->format('M') }}</div>
                        <div class="hollis-tabular mt-1 text-xl font-light text-[#1a1d1b] dark:text-white">
                            ৳{{ number_format($d['monthOut'], 0) }}
                        </div>
                    </div>
                    <div>
                        <div class="hollis-mono-label">{{ __('Net Cashflow (IN - OUT)') }}</div>
                        <div class="hollis-tabular mt-1 text-xl font-light {{ $d['netCashflow'] >= 0 ? 'text-[#2c7a4b]' : 'text-[#bf3b2b]' }}">
                            ৳{{ number_format($d['netCashflow'], 0) }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Account Balances Card --}}
            <div class="hollis-card flex flex-col justify-between p-5 lg:col-span-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-[15.5px] font-medium tracking-tight text-[#1a1d1b] dark:text-white">
                                {{ __('Account Balances') }}
                            </h3>
                            <p class="text-xs text-[#7b817d]">{{ $d['accounts']->count() }} {{ __('Accounts') }}</p>
                        </div>
                        <div class="hollis-tabular text-2xl font-light text-[#1a1d1b] dark:text-white">
                            ৳{{ number_format($d['totalAccountBalance'], 0) }}
                        </div>
                    </div>

                    @if($d['accounts']->isNotEmpty())
                        @php
                            $absSum = max(1, $d['accounts']->sum(fn ($a) => max(0, $a['balance'])));
                        @endphp
                        <div class="mt-4 flex h-3 w-full gap-1 overflow-hidden rounded">
                            @foreach($d['accounts'] as $idx => $acc)
                                @php
                                    $w = max(6, (int) round((max(0, $acc['balance']) / $absSum) * 100));
                                @endphp
                                <div class="rounded-[3px]" style="width: {{ $w }}%; background-color: {{ $pineColors[$idx % count($pineColors)] }};"></div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                        @forelse($d['accounts'] as $idx => $acc)
                            <div class="flex items-center justify-between py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-[10px] border border-[#1a1d1b]/10 bg-[#f6f6f3] dark:border-white/10 dark:bg-gray-800">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $pineColors[$idx % count($pineColors)] }};"></span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-[#1a1d1b] dark:text-white">{{ $acc['name'] }}</div>
                                        <div class="font-mono text-[11px] text-[#7b817d]">{{ $acc['account_no'] }}</div>
                                    </div>
                                </div>
                                <div class="hollis-tabular text-sm font-semibold text-[#1a1d1b] dark:text-white">
                                    ৳{{ number_format($acc['balance'], 0) }}
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-[#7b817d]">{{ __('Accounts') }}: —</div>
                        @endforelse
                    </div>
                </div>

                @if($d['canSeeFinance'])
                    <div class="mt-3 border-t border-[#1a1d1b]/10 pt-3 text-right dark:border-white/10">
                        <a href="{{ \App\Filament\Pages\FinancialSummaryReport::getUrl() }}" class="text-xs font-medium text-[#1a1d1b] hover:underline dark:text-emerald-400">
                            {{ __('Farm Financial P&L') }} &rsaquo;
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Row 3: Recent Farm Ledger Table (2.15fr) + Livestock & Advisories (1fr) --}}
        <div class="grid gap-4 lg:grid-cols-12">
            {{-- Recent Activity Table Card --}}
            <div class="hollis-card flex flex-col justify-between overflow-hidden lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2 p-5 pb-4">
                    <div>
                        <h3 class="text-[15.5px] font-medium tracking-tight text-[#1a1d1b] dark:text-white">
                            {{ __('Cashbook / Ledger') }}
                        </h3>
                        <p class="text-xs text-[#7b817d]">{{ __('Recent cash movement and unpaid invoices') }}</p>
                    </div>
                    <div class="inline-flex rounded-[10px] border border-[#1a1d1b]/10 bg-[#f6f6f3] p-0.5 text-xs dark:border-white/10 dark:bg-gray-800">
                        <button type="button" wire:click="setLedgerFilter('all')"
                            class="rounded-[8px] px-2.5 py-1 font-medium {{ $ledgerFilter === 'all' ? 'bg-[#fdfdfb] text-[#1a1d1b] shadow-sm dark:bg-gray-700 dark:text-white' : 'text-[#4b514d] dark:text-gray-300' }}">
                            {{ __('All') }}
                        </button>
                        <button type="button" wire:click="setLedgerFilter('due')"
                            class="rounded-[8px] px-2.5 py-1 font-medium {{ $ledgerFilter === 'due' ? 'bg-[#fdfdfb] text-[#1a1d1b] shadow-sm dark:bg-gray-700 dark:text-white' : 'text-[#4b514d] dark:text-gray-300' }}">
                            {{ __('Unpaid') }} <span class="ml-0.5 font-semibold text-[#bf3b2b]">{{ $d['unpaidSalesCount'] }}</span>
                        </button>
                        <button type="button" wire:click="setLedgerFilter('in')"
                            class="rounded-[8px] px-2.5 py-1 font-medium {{ $ledgerFilter === 'in' ? 'bg-[#fdfdfb] text-[#1a1d1b] shadow-sm dark:bg-gray-700 dark:text-white' : 'text-[#4b514d] dark:text-gray-300' }}">
                            {{ __('IN') }}
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-[13px]">
                        <thead class="hollis-table-head">
                            <tr>
                                <th class="py-2.5 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Date') }}</th>
                                <th class="px-2 py-2.5 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Account') }}</th>
                                <th class="px-2 py-2.5 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Description') }}</th>
                                <th class="px-2 py-2.5 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Category') }}</th>
                                <th class="px-2 py-2.5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Amount') }}</th>
                                <th class="py-2.5 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                            @forelse($d['ledgerRows'] as $row)
                                <tr class="{{ $row['flagged'] ? 'hollis-row-flag' : 'hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]' }}">
                                    <td class="whitespace-nowrap py-3 pl-5 pr-2 text-[#4b514d] dark:text-gray-300">{{ $row['date'] }}</td>
                                    <td class="px-2 py-3 font-mono text-xs text-[#7b817d]">{{ $row['ref'] }}</td>
                                    <td class="px-2 py-3 font-medium {{ $row['flagged'] ? 'text-[#bf3b2b]' : 'text-[#1a1d1b] dark:text-white' }}">{{ \Illuminate\Support\Str::limit($row['party'], 34) }}</td>
                                    <td class="px-2 py-3 text-[#4b514d] dark:text-gray-300">{{ $row['category'] }}</td>
                                    <td class="hollis-tabular whitespace-nowrap px-2 py-3 text-right font-medium text-[#1a1d1b] dark:text-white">
                                        {{ $row['is_in'] ? '+' : '−' }}৳{{ number_format($row['amount'], 2) }}
                                    </td>
                                    <td class="whitespace-nowrap py-3 pl-2 pr-5 text-right font-mono text-[11px] tracking-[0.06em] {{ $row['flagged'] ? 'text-[#bf3b2b]' : ($row['is_in'] ? 'text-[#285446] dark:text-emerald-400' : 'text-[#7b817d]') }}">
                                        [{{ $row['status'] }}]
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-xs text-[#7b817d]">{{ __('No records found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between border-t border-[#1a1d1b]/10 px-5 py-3 text-xs dark:border-white/10">
                    <span class="text-[#7b817d]">{{ __('Showing latest entries') }}</span>
                    @if($d['canSeeFinance'])
                        <a href="{{ \App\Filament\Resources\Transactions\TransactionResource::getUrl() }}" class="font-medium text-[#1a1d1b] hover:underline dark:text-white">
                            {{ __('Cashbook / Ledger') }} &rsaquo;
                        </a>
                    @endif
                </div>
            </div>

            {{-- Right Card: Livestock Breakdown & Farm Advisories --}}
            <div class="hollis-card flex flex-col justify-between p-5 lg:col-span-4">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[15.5px] font-medium tracking-tight text-[#1a1d1b] dark:text-white">
                                {{ __('Livestock') }}
                            </h3>
                            <p class="text-xs text-[#7b817d]">{{ $d['livingAnimals'] }} + {{ number_format($d['runningBirds']) }} {{ __('Active') }}</p>
                        </div>
                        @if($d['alertCount'] > 0)
                            <span class="rounded-full border border-[#f1cfc8] bg-[#fbefec] px-2.5 py-0.5 font-mono text-[11px] font-medium text-[#bf3b2b]">
                                {{ $d['alertCount'] }} {{ __('OPEN') }}
                            </span>
                        @endif
                    </div>

                    @php
                        $maxType = max(1, $d['typeRows']->max('count') ?? 1);
                    @endphp
                    <div class="mt-4 space-y-3">
                        @foreach($d['typeRows'] as $tr)
                            @php
                                $pct = max(4, (int) round(($tr['count'] / $maxType) * 100));
                            @endphp
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="font-medium text-[#1a1d1b] dark:text-white">{{ $tr['name'] }}</span>
                                    <span class="hollis-tabular text-[#4b514d] dark:text-gray-300">{{ number_format($tr['count']) }}</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#1a1d1b]/10 dark:bg-white/10">
                                    <div class="h-full rounded-full {{ $tr['mode'] === 'batch' ? 'bg-[#5b8a7a]' : 'bg-[#1d4338]' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Hollis-style Suggests / Advisories Box --}}
                <div class="mt-5 rounded-xl border border-[#c7d8d0] bg-[#f1f6f3] p-3.5 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                    <div class="font-mono text-[11px] font-semibold uppercase tracking-[0.10em] text-[#285446] dark:text-emerald-300">
                        ✦ {{ __('Farm Alerts & Reminders') }}
                    </div>
                    <ul class="mt-2 space-y-1 text-xs text-[#4b514d] dark:text-gray-300">
                        <li>• {{ __('Low Stock Items') }}: <strong>{{ $d['lowStockItems']->count() }}</strong></li>
                        <li>• {{ __('Due Vaccinations') }}: <strong>{{ $d['dueVaccinations']->count() }}</strong></li>
                        <li>• {{ __('Upcoming Births') }}: <strong>{{ $d['upcomingCalvings']->count() }}</strong></li>
                        <li>• {{ __('Milk/Meat Withdrawal') }}: <strong>{{ $d['activeWithdrawals']->count() }}</strong></li>
                    </ul>
                    @if($d['canSeeFinance'])
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ \App\Filament\Pages\AnimalProfitLossReport::getUrl() }}"
                               class="rounded-lg bg-[#1d4338] px-3 py-1.5 text-xs font-medium text-[#f6f8f6] hover:bg-[#16332c]">
                                {{ __('Animal P&L Report') }}
                            </a>
                            <a href="{{ \App\Filament\Pages\BatchProfitLossReport::getUrl() }}"
                               class="rounded-lg border border-[#1a1d1b]/15 bg-[#fdfdfb] px-3 py-1.5 text-xs font-medium text-[#1a1d1b] hover:bg-[#f6f6f3]">
                                {{ __('Poultry Batch P&L') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
