<x-filament-panels::page>
    @php
        $d = $this->getDashboardData();
        $totalHead = $scope === 'individual'
            ? $d['livingAnimals']
            : ($scope === 'batch' ? $d['runningBirds'] : ($d['livingAnimals'] + $d['runningBirds']));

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
        $ticks = min(14, max(1, (int) ceil($d['todayMilk'] > 0 ? min(14, $d['todayMilk'] / 4) : 2)));
        $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp

    <div class="h-stack">
        {{-- Hero Header Row --}}
        <div class="h-hero">
            <div>
                <h1 class="h-hero-title">{{ __('Farm Overview') }}</h1>
                <p class="h-hero-sub">
                    {{ __('Operations look steady.') }}
                    @if($d['alertCount'] > 0)
                        <span class="h-danger">{{ $d['alertCount'] }} {{ __('items need attention') }}</span>
                        — {{ __('check alerts, due vaccines or unpaid invoices.') }}
                    @else
                        {{ __('All herds, flocks and stock levels are healthy.') }}
                    @endif
                </p>
            </div>

            <div class="h-hero-actions">
                <div class="h-seg">
                    @foreach(['all' => __('All'), 'individual' => __('Cow') . ' / ' . __('Goat'), 'batch' => __('Poultry & Ducks')] as $key => $label)
                        <button type="button" wire:click="setScope('{{ $key }}')"
                            class="h-seg-btn {{ $scope === $key ? 'active' : '' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="h-pill-select">{{ $nowLoc->translatedFormat('M Y') }}</div>

                <a href="{{ \App\Filament\Pages\QuickMilkEntry::getUrl() }}" class="h-btn-primary">
                    {{ __('Quick Bulk Milk Entry') }} &rsaquo;
                </a>
            </div>
        </div>

        {{-- Row 1: 4-Column KPI Strip --}}
        <div class="h-kpi-grid">
            <div class="h-card h-kpi-card">
                <div>
                    <div class="h-mono-label">{{ __('Livestock') }}</div>
                    <div class="h-kpi-val">{{ number_format($totalHead) }}</div>
                </div>
                <div class="h-kpi-foot">
                    <span class="h-pos" style="font-size:12px;white-space:nowrap">{{ $d['livingAnimals'] }} {{ __('Animals') }} · {{ number_format($d['runningBirds']) }} {{ __('Poultry') }}</span>
                    <svg width="74" height="24" viewBox="0 0 120 32" style="flex-shrink:0">
                        <polyline fill="none" stroke="#285446" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" points="{{ $poly }}" />
                    </svg>
                </div>
            </div>

            <div class="h-card h-kpi-card">
                <div>
                    <div class="h-mono-label">{{ __("Today's Milk & Eggs") }}</div>
                    <div class="h-kpi-val">{{ number_format($d['todayMilk'], 1) }}<span class="h-kpi-suffix">{{ __('L') }}</span></div>
                </div>
                <div class="h-kpi-foot">
                    <span>{{ __('Eggs') }}: <strong>{{ number_format($d['todayEggs']) }}</strong> {{ __('pcs') }}</span>
                    <div class="h-ticks">
                        @for($t = 1; $t <= 14; $t++)
                            <span class="h-tick {{ $t <= $ticks ? 'on' : '' }}"></span>
                        @endfor
                    </div>
                </div>
            </div>

            <div class="h-card h-kpi-card">
                <div>
                    <div class="h-mono-label">{{ __('This Month Net Cashflow') }}</div>
                    <div class="h-kpi-val {{ $d['netCashflow'] < 0 ? 'danger' : '' }}">{{ $fmtMoney($d['netCashflow']) }}</div>
                </div>
                <div>
                    <div class="h-progress-track">
                        <div style="width: {{ $inPct }}%; background:#1d4338"></div>
                        <div style="width: {{ $outPct }}%; background:#9fbcb1"></div>
                    </div>
                    <div class="h-kpi-foot" style="margin-top:8px">
                        <span>{{ __('IN') }}: {{ $fmtMoney($d['monthIn']) }} · {{ __('OUT') }}: {{ $fmtMoney($d['monthOut']) }}</span>
                    </div>
                </div>
            </div>

            <div class="h-card h-kpi-card alert">
                <div>
                    <div class="h-mono-label danger">{{ __('Receivables & Alerts') }}</div>
                    <div class="h-kpi-val danger">
                        @if($d['canSeeFinance'] && $d['unpaidSalesTotal'] > 0)
                            {{ $fmtMoney($d['unpaidSalesTotal']) }}
                        @else
                            {{ $d['alertCount'] }}
                        @endif
                    </div>
                </div>
                <div class="h-kpi-foot">
                    <span>{{ $d['unpaidSalesCount'] }} {{ __('Unpaid') }} · {{ $d['dueVaccinations']->count() }} {{ __('Vaccine') }} · {{ $d['lowStockItems']->count() }} {{ __('Stock') }}</span>
                </div>
            </div>
        </div>

        {{-- Row 2: Cash Movement + Account Balances --}}
        <div class="h-row-2-1">
            <div class="h-card h-card-pad">
                <div class="h-card-head">
                    <div>
                        <h3 class="h-card-title">{{ __('Monthly Cash IN vs OUT (Last 6 Months)') }}</h3>
                        <p class="h-card-sub">{{ __('All active farm accounts in BDT') }}</p>
                    </div>
                    <div class="h-legend">
                        <span><i class="h-legend-dot" style="background:#1d4338"></i>{{ __('IN') }}</span>
                        <span><i class="h-legend-dot" style="background:#d8dad6"></i>{{ __('OUT') }}</span>
                    </div>
                </div>

                <div class="h-chart-area">
                    @foreach($d['months'] as $m)
                        @php
                            $inH = max(6, (int) round(($m['in'] / $d['maxBar']) * 165));
                            $outH = max(6, (int) round(($m['out'] / $d['maxBar']) * 165));
                            $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp
                        <div class="h-bar-col">
                            <div class="h-bar-pair">
                                <div class="h-bar-in" style="height: {{ $inH }}px" title="{{ __('IN') }}: ৳{{ number_format($m['in'], 0) }}"></div>
                                <div class="h-bar-out" style="height: {{ $outH }}px" title="{{ __('OUT') }}: ৳{{ number_format($m['out'], 0) }}"></div>
                            </div>
                            <span class="h-bar-lbl {{ $m['current'] ? 'cur' : '' }}">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="h-flow-stats">
                    <div>
                        <div class="h-mono-label">{{ __('IN') }} · {{ $nowLoc->translatedFormat('M') }}</div>
                        <div class="h-flow-num">৳{{ number_format($d['monthIn'], 0) }}</div>
                    </div>
                    <div>
                        <div class="h-mono-label">{{ __('OUT') }} · {{ $nowLoc->translatedFormat('M') }}</div>
                        <div class="h-flow-num">৳{{ number_format($d['monthOut'], 0) }}</div>
                    </div>
                    <div>
                        <div class="h-mono-label">{{ __('Net Cashflow (IN - OUT)') }}</div>
                        <div class="h-flow-num {{ $d['netCashflow'] >= 0 ? 'h-pos' : 'h-danger' }}">{{ $fmtMoney($d['netCashflow']) }}</div>
                    </div>
                </div>
            </div>

            <div class="h-card h-card-pad">
                <div>
                    <div class="h-card-head">
                        <div>
                            <h3 class="h-card-title">{{ __('Account Balances') }}</h3>
                            <p class="h-card-sub">{{ $d['accounts']->count() }} {{ __('Accounts') }}</p>
                        </div>
                        <div style="font-size:24px;font-weight:300;font-variant-numeric:tabular-nums">
                            {{ $fmtMoney($d['totalAccountBalance']) }}
                        </div>
                    </div>

                    @if($d['accounts']->isNotEmpty())
                        @php
                            $absSum = max(1, $d['accounts']->sum(fn ($a) => max(0, $a['balance'])));
                            $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp
                        <div class="h-stack-bar">
                            @foreach($d['accounts'] as $idx => $acc)
                                @php
                                    $w = max(8, (int) round((max(0, $acc['balance']) / $absSum) * 100));
                                    $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp
                                <div style="width: {{ $w }}%; background-color: {{ $pineColors[$idx % count($pineColors)] }}; border-radius:3px;"></div>
                            @endforeach
                        </div>
                    @endif

                    <div class="h-account-list">
                        @forelse($d['accounts'] as $idx => $acc)
                            <div class="h-account-row">
                                <div class="h-account-left">
                                    <div class="h-account-tile">
                                        <span class="h-dot" style="background-color: {{ $pineColors[$idx % count($pineColors)] }};"></span>
                                    </div>
                                    <div>
                                        <div class="h-account-name">{{ $acc['name'] }}</div>
                                        <div class="h-account-sub">{{ $acc['account_no'] }}</div>
                                    </div>
                                </div>
                                <div class="h-account-bal">{{ $fmtMoney($acc['balance']) }}</div>
                            </div>
                        @empty
                            <div class="h-card-sub" style="padding:18px 0;text-align:center">{{ __('No records found') }}</div>
                        @endforelse
                    </div>
                </div>

                @if($d['canSeeFinance'])
                    <div style="border-top:1px solid var(--h-line); padding-top:12px; text-align:right; font-size:12.5px;">
                        <a href="{{ \App\Filament\Pages\FinancialSummaryReport::getUrl() }}" class="h-link">{{ __('Farm Financial P&L') }} &rsaquo;</a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Row 3: Recent Ledger Table + Livestock & Advisories --}}
        <div class="h-row-2-1">
            <div class="h-card" style="overflow:hidden;">
                <div class="h-card-head" style="padding:20px 20px 14px;">
                    <div>
                        <h3 class="h-card-title">{{ __('Cashbook / Ledger') }}</h3>
                        <p class="h-card-sub">{{ __('Recent cash movement and unpaid invoices') }}</p>
                    </div>
                    <div class="h-seg">
                        <button type="button" wire:click="setLedgerFilter('all')" class="h-seg-btn {{ $ledgerFilter === 'all' ? 'active' : '' }}">{{ __('All') }}</button>
                        <button type="button" wire:click="setLedgerFilter('due')" class="h-seg-btn {{ $ledgerFilter === 'due' ? 'active' : '' }}">
                            {{ __('Unpaid') }} <span class="h-danger" style="margin-left:3px">{{ $d['unpaidSalesCount'] }}</span>
                        </button>
                        <button type="button" wire:click="setLedgerFilter('in')" class="h-seg-btn {{ $ledgerFilter === 'in' ? 'active' : '' }}">{{ __('IN') }}</button>
                    </div>
                </div>

                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Account') }}</th>
                                <th>{{ __('Description') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th class="h-right">{{ __('Amount') }}</th>
                                <th class="h-right">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($d['ledgerRows'] as $row)
                                <tr class="{{ $row['flagged'] ? 'h-row-flag' : '' }}">
                                    <td class="h-nowrap">{{ $row['date'] }}</td>
                                    <td class="h-nowrap" style="font-family:ui-monospace,monospace;font-size:11.5px;color:var(--h-ink-3)">{{ $row['ref'] }}</td>
                                    <td style="font-weight:500" class="{{ $row['flagged'] ? 'h-danger' : '' }}">{{ \Illuminate\Support\Str::limit($row['party'], 30) }}</td>
                                    <td>{{ $row['category'] }}</td>
                                    <td class="h-right h-nowrap" style="font-weight:500">{{ $row['is_in'] ? '+' : '−' }}৳{{ number_format($row['amount'], 2) }}</td>
                                    <td class="h-right h-nowrap">
                                        <span class="h-status {{ $row['flagged'] ? 'danger' : ($row['is_in'] ? 'pine' : 'muted') }}">
                                            [{{ $row['status'] }}]
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="h-card-foot">
                    <span>{{ __('Showing latest entries') }}</span>
                    @if($d['canSeeFinance'])
                        <a href="{{ \App\Filament\Resources\Transactions\TransactionResource::getUrl() }}" class="h-link">{{ __('Cashbook / Ledger') }} &rsaquo;</a>
                    @endif
                </div>
            </div>

            <div class="h-card h-card-pad">
                <div>
                    <div class="h-card-head">
                        <div>
                            <h3 class="h-card-title">{{ __('Livestock') }}</h3>
                            <p class="h-card-sub">{{ $d['livingAnimals'] }} + {{ number_format($d['runningBirds']) }} {{ __('Active') }}</p>
                        </div>
                        @if($d['alertCount'] > 0)
                            <span class="h-open-pill">{{ $d['alertCount'] }} {{ __('OPEN') }}</span>
                        @endif
                    </div>

                    @php
                        $maxType = max(1, $d['typeRows']->max('count') ?? 1);
                        $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp
                    <div class="h-type-list">
                        @foreach($d['typeRows'] as $tr)
                            @php
                                $pct = max(4, (int) round(($tr['count'] / $maxType) * 100));
                                $fmtMoney = fn (float $val): string => ($val < 0 ? '−' : '').'৳'.number_format(abs($val), 0);
        $nowLoc = now()->locale(app()->getLocale());
    @endphp
                            <div>
                                <div class="h-type-top">
                                    <span style="font-weight:500">{{ $tr['name'] }}</span>
                                    <span style="font-variant-numeric:tabular-nums;color:var(--h-ink-2)">{{ number_format($tr['count']) }}</span>
                                </div>
                                <div class="h-type-bar">
                                    <div style="height:100%;width: {{ $pct }}%;background:{{ $tr['mode'] === 'batch' ? '#5b8a7a' : '#1d4338' }};border-radius:4px"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="h-advisory-box">
                    <div class="h-advisory-kicker">✦ {{ __('Farm Alerts & Reminders') }}</div>
                    <ul class="h-advisory-list">
                        <li>• {{ __('Low Stock Items') }}: <strong>{{ $d['lowStockItems']->count() }}</strong></li>
                        <li>• {{ __('Due Vaccinations') }}: <strong>{{ $d['dueVaccinations']->count() }}</strong></li>
                        <li>• {{ __('Upcoming Births') }}: <strong>{{ $d['upcomingCalvings']->count() }}</strong></li>
                        <li>• {{ __('Milk/Meat Withdrawal') }}: <strong>{{ $d['activeWithdrawals']->count() }}</strong></li>
                    </ul>
                    @if($d['canSeeFinance'])
                        <div class="h-advisory-actions">
                            <a href="{{ \App\Filament\Pages\AnimalProfitLossReport::getUrl() }}" class="h-btn-primary" style="font-size:12px;padding:7px 12px">{{ __('Animal P&L') }}</a>
                            <a href="{{ \App\Filament\Pages\BatchProfitLossReport::getUrl() }}" class="h-btn-outline">{{ __('Batch P&L') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
