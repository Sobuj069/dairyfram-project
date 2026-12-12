<x-filament-panels::page>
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
            <button type="button" wire:click="exportXlsx" class="h-btn-primary">{{ __('Export Excel') }}</button>
        </div>

        <div class="h-card" style="padding:10px 14px;display:flex;gap:8px;flex-wrap:wrap">
            @foreach ([
                'milk' => __('Milk Yield Ranking'),
                'eggs' => __('Egg Production & Laying %'),
                'growth' => __('Weight Growth & ADG'),
                'costs_mortality' => __('Cost & Mortality Breakdown'),
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="h-btn-primary"
                    style="background:{{ $tab === $key ? '#1d4338' : '#e6efea' }};color:{{ $tab === $key ? '#fdfdfb' : '#1d4338' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($tab === 'milk')
            @php $milkRows = $this->getMilkRows(); @endphp
            <div class="h-card" style="overflow:hidden">
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Tag No.') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th class="h-right">{{ __('Days') }}</th>
                                <th class="h-right">{{ __('Morning (L)') }}</th>
                                <th class="h-right">{{ __('Evening (L)') }}</th>
                                <th class="h-right">{{ __('Total (L)') }}</th>
                                <th class="h-right">{{ __('Avg / Day') }}</th>
                                <th class="h-right">{{ __('Fat %') }}</th>
                                <th class="h-right">{{ __('Milk Income') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($milkRows as $idx => $r)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td style="font-weight:600;color:#1d4338">{{ $r['tag_no'] }}</td>
                                    <td>{{ $r['name'] }}</td>
                                    <td>{{ $r['type'] }}</td>
                                    <td class="h-right">{{ $r['days'] }}</td>
                                    <td class="h-right">{{ number_format($r['morning_qty'], 1) }}</td>
                                    <td class="h-right">{{ number_format($r['evening_qty'], 1) }}</td>
                                    <td class="h-right" style="font-weight:600">{{ number_format($r['total_qty'], 2) }}</td>
                                    <td class="h-right">{{ number_format($r['avg_daily'], 2) }} L</td>
                                    <td class="h-right">{{ $r['avg_fat'] !== null ? number_format($r['avg_fat'], 2).'%' : '-' }}</td>
                                    <td class="h-right h-pos">৳{{ number_format($r['revenue'], 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($tab === 'eggs')
            @php $eggRows = $this->getEggRows(); @endphp
            <div class="h-card" style="overflow:hidden">
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Batch No.') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th class="h-right">{{ __('Alive') }}</th>
                                <th class="h-right">{{ __('Days') }}</th>
                                <th class="h-right">{{ __('Good Eggs') }}</th>
                                <th class="h-right">{{ __('Broken Eggs') }}</th>
                                <th class="h-right">{{ __('Total') }}</th>
                                <th class="h-right">{{ __('Laying %') }}</th>
                                <th class="h-right">{{ __('Egg Income') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($eggRows as $r)
                                <tr>
                                    <td style="font-weight:600;color:#1d4338">{{ $r['batch_no'] }}</td>
                                    <td>{{ $r['name'] }}</td>
                                    <td>{{ $r['type'] }}</td>
                                    <td class="h-right">{{ number_format($r['birds']) }}</td>
                                    <td class="h-right">{{ $r['days'] }}</td>
                                    <td class="h-right">{{ number_format($r['good_qty']) }}</td>
                                    <td class="h-right h-danger">{{ number_format($r['broken_qty']) }}</td>
                                    <td class="h-right" style="font-weight:600">{{ number_format($r['total_qty']) }}</td>
                                    <td class="h-right">{{ number_format($r['laying_percent'], 1) }}%</td>
                                    <td class="h-right h-pos">৳{{ number_format($r['revenue'], 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="10" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($tab === 'growth')
            @php $growthRows = $this->getGrowthRows(); @endphp
            <div class="h-card" style="overflow:hidden">
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Tag No.') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="h-right">{{ __('Start Weight') }}</th>
                                <th class="h-right">{{ __('Latest Weight') }}</th>
                                <th class="h-right">{{ __('Total Gain') }}</th>
                                <th class="h-right">{{ __('Days') }}</th>
                                <th class="h-right">{{ __('ADG (kg/day)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($growthRows as $r)
                                <tr>
                                    <td style="font-weight:600;color:#1d4338">{{ $r['tag_no'] }}</td>
                                    <td>{{ $r['name'] }}</td>
                                    <td>{{ $r['type'] }}</td>
                                    <td><span class="h-status muted">[{{ __(ucfirst($r['status'])) }}]</span></td>
                                    <td class="h-right">{{ number_format($r['start_weight'], 2) }} kg</td>
                                    <td class="h-right">{{ number_format($r['latest_weight'], 2) }} kg</td>
                                    <td class="h-right {{ $r['total_gain'] >= 0 ? 'h-pos' : 'h-danger' }}">{{ number_format($r['total_gain'], 2) }} kg</td>
                                    <td class="h-right">{{ $r['days'] }}</td>
                                    <td class="h-right" style="font-weight:600">{{ number_format($r['adg_kg'], 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            @php
                $cm = $this->getCostAndMortality();
                $costTypes = \App\Models\CostEntry::costTypes();
            @endphp
            <div class="h-kpi-grid">
                <div class="h-card h-kpi-card">
                    <div class="h-mono-label">{{ __('Treatments') }}</div>
                    <div class="h-kpi-val danger">৳{{ number_format($cm['treatmentsTotal'], 0) }}</div>
                </div>
                <div class="h-card h-kpi-card">
                    <div class="h-mono-label">{{ __('Vaccinations') }}</div>
                    <div class="h-kpi-val danger">৳{{ number_format($cm['vaccinationsTotal'], 0) }}</div>
                </div>
                <div class="h-card h-kpi-card alert">
                    <div class="h-mono-label danger">{{ __('Total Mortality') }}</div>
                    <div class="h-kpi-val danger">{{ number_format($cm['totalMortalityQty']) }}</div>
                </div>
            </div>

            <div class="h-row-1-1">
                <div class="h-card" style="overflow:hidden">
                    <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);font-weight:600">{{ __('Costs by Type') }}</div>
                    <div class="h-table-wrap">
                        <table class="h-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Cost Type') }}</th>
                                    <th class="h-right">{{ __('Entries') }}</th>
                                    <th class="h-right">{{ __('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cm['costsByType'] as $row)
                                    <tr>
                                        <td>{{ $costTypes[$row->cost_type] ?? $row->cost_type }}</td>
                                        <td class="h-right">{{ $row->entries }}</td>
                                        <td class="h-right h-danger">৳{{ number_format((float) $row->total, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="h-card" style="overflow:hidden">
                    <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);font-weight:600">{{ __('Feed Consumption Breakdown') }}</div>
                    <div class="h-table-wrap">
                        <table class="h-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Feed Item') }}</th>
                                    <th class="h-right">{{ __('Qty') }}</th>
                                    <th class="h-right">{{ __('Total Cost') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cm['feedByItem'] as $item)
                                    <tr>
                                        <td>{{ $item['item'] }}</td>
                                        <td class="h-right">{{ number_format($item['qty'], 2) }} {{ $item['unit'] }}</td>
                                        <td class="h-right h-danger">৳{{ number_format($item['total_cost'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="h-card" style="overflow:hidden">
                <div style="padding:12px 16px;border-bottom:1px solid var(--h-line);font-weight:600">{{ __('Mortality Log') }}</div>
                <div class="h-table-wrap">
                    <table class="h-table">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Animal / Batch') }}</th>
                                <th class="h-right">{{ __('Qty') }}</th>
                                <th>{{ __('Cause') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cm['deaths'] as $d)
                                <tr>
                                    <td>{{ $d['date'] }}</td>
                                    <td>{{ __($d['target_type']) }}</td>
                                    <td style="font-weight:600">{{ $d['target'] }}</td>
                                    <td class="h-right h-danger">{{ $d['qty'] }}</td>
                                    <td>{{ $d['cause'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--h-ink-3)">{{ __('No records found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
