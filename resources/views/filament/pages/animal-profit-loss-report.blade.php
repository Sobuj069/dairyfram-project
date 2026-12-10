<x-filament-panels::page>
    @php($rows = $this->getRows())
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">Animal Type</label>
                    <select wire:model.live="animalTypeId" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">All Types</option>
                        @foreach($this->getAnimalTypes() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">Status</label>
                    <select wire:model.live="status" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800">
                        <option value="">All Statuses</option>
                        @foreach($this->getStatuses() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="button" wire:click="exportCsv" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                Export CSV
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-gray-200 bg-gray-50 uppercase text-gray-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="px-3 py-3">Tag</th>
                        <th class="px-3 py-3">Name</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Purchase</th>
                        <th class="px-3 py-3 text-right">Feed</th>
                        <th class="px-3 py-3 text-right">Health</th>
                        <th class="px-3 py-3 text-right">Breed/Ovh</th>
                        <th class="px-3 py-3 text-right">Total Cost</th>
                        <th class="px-3 py-3 text-right">Milk (L)</th>
                        <th class="px-3 py-3 text-right">Milk Income</th>
                        <th class="px-3 py-3 text-right">Sale Income</th>
                        <th class="px-3 py-3 text-right">Net P&amp;L</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @forelse($rows as $r)
                        <tr>
                            <td class="px-3 py-2 font-semibold">{{ $r['tag_no'] }}</td>
                            <td class="px-3 py-2">{{ $r['name'] }}</td>
                            <td class="px-3 py-2">{{ $r['type'] }}</td>
                            <td class="px-3 py-2">{{ ucfirst($r['status']) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['purchase'], 0) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['feed'], 0) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['health'], 0) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['breeding'] + $r['overhead'], 0) }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-red-600">৳{{ number_format($r['total_cost'], 0) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($r['milk_litres'], 1) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['milk_income'], 0) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($r['sale_income'], 0) }}</td>
                            <td class="px-3 py-2 text-right font-bold {{ $r['net_profit'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                ৳{{ number_format($r['net_profit'], 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="px-4 py-6 text-center text-gray-500">No animal records found.</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="border-t-2 border-gray-300 bg-gray-50 font-bold dark:border-white/20 dark:bg-gray-800">
                        <tr>
                            <td colspan="8" class="px-3 py-2 text-right">TOTAL:</td>
                            <td class="px-3 py-2 text-right text-red-600">৳{{ number_format($rows->sum('total_cost'), 0) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($rows->sum('milk_litres'), 1) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($rows->sum('milk_income'), 0) }}</td>
                            <td class="px-3 py-2 text-right">৳{{ number_format($rows->sum('sale_income'), 0) }}</td>
                            @php($net = $rows->sum('net_profit'))
                            <td class="px-3 py-2 text-right {{ $net >= 0 ? 'text-emerald-600' : 'text-red-600' }}">৳{{ number_format($net, 0) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</x-filament-panels::page>
