<x-filament-panels::page>
    @php($rows = $this->getRows())
    <div class="space-y-4">
        <div class="hollis-card flex flex-wrap items-end justify-between gap-4 p-4">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="hollis-mono-label block">{{ __('Animal Type') }}</label>
                    <select wire:model.live="animalTypeId" class="mt-1 rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">{{ __('All Types') }}</option>
                        @foreach($this->getAnimalTypes() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="hollis-mono-label block">{{ __('Status') }}</label>
                    <select wire:model.live="status" class="mt-1 rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($this->getStatuses() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="button" wire:click="exportCsv" class="rounded-[10px] bg-[#1d4338] px-4 py-2 text-xs font-medium text-[#f6f8f6] shadow-sm hover:bg-[#16332c]">
                {{ __('Export CSV') }}
            </button>
        </div>

        <div class="hollis-card overflow-x-auto">
            <table class="w-full border-collapse text-left text-[13px]">
                <thead class="hollis-table-head">
                    <tr>
                        <th class="py-3 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Tag') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Name') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Type') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Status') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Purchase') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Feed') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Health') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Breed/Overhead') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Total Cost') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Milk (L)') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Milk Income') }}</th>
                        <th class="px-2 py-3 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Sale Income') }}</th>
                        <th class="py-3 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Net P&L') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                    @forelse($rows as $r)
                        <tr class="hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]">
                            <td class="py-3 pl-5 pr-2 font-semibold text-[#1d4338] dark:text-emerald-400">{{ $r['tag_no'] }}</td>
                            <td class="px-2 py-3">{{ $r['name'] }}</td>
                            <td class="px-2 py-3">{{ $r['type'] }}</td>
                            <td class="px-2 py-3 font-mono text-[11px] uppercase text-[#7b817d]">[{{ __(ucfirst($r['status'])) }}]</td>
                            <td class="hollis-tabular px-2 py-3 text-right">৳{{ number_format($r['purchase'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right">৳{{ number_format($r['feed'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right">৳{{ number_format($r['health'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right">৳{{ number_format($r['breeding'] + $r['overhead'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right font-semibold text-[#bf3b2b]">৳{{ number_format($r['total_cost'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right">{{ number_format($r['milk_litres'], 1) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#285446]">৳{{ number_format($r['milk_income'], 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#2c7a4b]">৳{{ number_format($r['sale_income'], 0) }}</td>
                            <td class="hollis-tabular py-3 pl-2 pr-5 text-right font-semibold {{ $r['net_profit'] >= 0 ? 'text-[#2c7a4b]' : 'text-[#bf3b2b]' }}">
                                ৳{{ number_format($r['net_profit'], 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="px-5 py-8 text-center text-gray-500">{{ __('No animal records found.') }}</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="border-t border-[#1a1d1b]/15 bg-[#f6f6f3] font-semibold dark:border-white/20 dark:bg-gray-800">
                        <tr>
                            <td colspan="8" class="px-3 py-3 text-right font-mono text-xs uppercase">{{ __('TOTAL:') }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#bf3b2b]">৳{{ number_format($rows->sum('total_cost'), 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right">{{ number_format($rows->sum('milk_litres'), 1) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#285446]">৳{{ number_format($rows->sum('milk_income'), 0) }}</td>
                            <td class="hollis-tabular px-2 py-3 text-right text-[#2c7a4b]">৳{{ number_format($rows->sum('sale_income'), 0) }}</td>
                            @php($net = $rows->sum('net_profit'))
                            <td class="hollis-tabular py-3 pl-2 pr-5 text-right {{ $net >= 0 ? 'text-[#2c7a4b]' : 'text-[#bf3b2b]' }}">৳{{ number_format($net, 0) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-filament-panels::page>
