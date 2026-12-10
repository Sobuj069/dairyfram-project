<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Date') }}</label>
                <input type="date" wire:model.live="date" class="mt-1 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <button type="button" wire:click="save" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                {{ __('Save All Milk Records') }}
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-emerald-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-200 bg-emerald-50 text-xs uppercase text-emerald-800 dark:border-white/10 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <tr>
                        <th class="px-4 py-3">{{ __('Tag No.') }}</th>
                        <th class="px-4 py-3">{{ __('Name') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Morning (L)') }}</th>
                        <th class="px-4 py-3">{{ __('Evening (L)') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Total (L)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @forelse ($rows as $index => $row)
                        <tr class="odd:bg-white even:bg-slate-50/70 hover:bg-emerald-50/40 dark:odd:bg-gray-900 dark:even:bg-white/[0.02]">
                            <td class="px-4 py-2 font-semibold text-emerald-700 dark:text-emerald-400">{{ $row['tag_no'] }}</td>
                            <td class="px-4 py-2">
                                {{ $row['name'] }}
                                @if($row['withdrawal'])
                                    <span class="ml-2 rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">{{ __('Withdrawal!') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2">{{ __(ucfirst($row['status'])) }}</td>
                            <td class="px-4 py-2">
                                <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.morning_qty"
                                    class="w-28 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                            </td>
                            <td class="px-4 py-2">
                                <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.evening_qty"
                                    class="w-28 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" />
                            </td>
                            <td class="px-4 py-2 text-right font-semibold">
                                {{ number_format((float) $row['morning_qty'] + (float) $row['evening_qty'], 2) }} L
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ __('No milking animals found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
