<x-filament-panels::page>
    @php($rows = $this->getRows())
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Animal Type') }}</label>
                    <select wire:model.live="animalTypeId" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">{{ __('All Batch Types') }}</option>
                        @foreach($this->getBatchTypes() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Status') }}</label>
                    <select wire:model.live="status" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">{{ __('All') }}</option>
                        @foreach($this->getStatuses() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="button" wire:click="exportCsv" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                {{ __('Export CSV') }}
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-emerald-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-emerald-200 bg-emerald-50 uppercase text-emerald-800 dark:border-white/10 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <tr>
                        <th class="px-3 py-3">{{ __('Batch No') }}</th>
                        <th class="px-3 py-3">{{ __('Name') }}</th>
                        <th class="px-3 py-3">{{ __('Type') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Start') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Alive') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Mort. %') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('FCR') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Total Cost') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Eggs') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Egg Income') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Sales') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Net P&L') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @forelse($rows as $r)
                        <tr class="odd:bg-white even:bg-slate-50/70 hover:bg-emerald-50/40 dark:odd:bg-gray-900 dark:even:bg-white/[0.02]">
                            <td class="px-3 py-2 font-semibold text-emerald-700 dark:text-emerald-400">{{ $r['batch_no'] }}</td>
                            <td class="px-3 py-2">{{ $r['name'] }}</td>
                            <td class="px-3 py-2">{{ $r['type'] }}</td>
                            <td class="px-3 py-2 text-right">{{ $r['initial_qty'] }}</td>
                            <td class="px-3 py-2 text-right">{{ $r['current_qty'] }}</td>
                            <td class="px-3 py-2 text-right text-rose-600">{{ $r['mortality_rate'] }}%</td>
                            <td class="px-3 py-2 text-right">{{ $r['fcr'] ?? '-' }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-rose-600">৳{{ number_format($r['total_cost'], 0) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($r['eggs']) }}</td>
                            <td class="px-3 py-2 text-right text-sky-600">৳{{ number_format($r['egg_income'], 0) }}</td>
                            <td class="px-3 py-2 text-right text-emerald-600">৳{{ number_format($r['sale_income'], 0) }}</td>
                            <td class="px-3 py-2 text-right font-bold {{ $r['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($r['net_profit'], 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="px-4 py-6 text-center text-gray-500">{{ __('No batches found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
