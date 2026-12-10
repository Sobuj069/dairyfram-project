<x-filament-panels::page>
    <div class="space-y-4">
        <div class="hollis-card flex flex-wrap items-end justify-between gap-4 p-4">
            <div>
                <label class="hollis-mono-label block">{{ __('Date') }}</label>
                <input type="date" wire:model.live="date" class="mt-1 rounded-[10px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800" />
            </div>
            <button type="button" wire:click="save" class="rounded-[10px] bg-[#1d4338] px-4 py-2 text-xs font-medium text-[#f6f8f6] shadow-sm hover:bg-[#16332c]">
                {{ __('Save All Milk Records') }}
            </button>
        </div>

        <div class="hollis-card overflow-x-auto">
            <table class="w-full border-collapse text-left text-[13px]">
                <thead class="hollis-table-head">
                    <tr>
                        <th class="py-3 pl-5 pr-2 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Tag No.') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Name') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Status') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Morning (L)') }}</th>
                        <th class="px-2 py-3 font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Evening (L)') }}</th>
                        <th class="py-3 pl-2 pr-5 text-right font-mono text-[11px] uppercase tracking-[0.11em] text-[#7b817d]">{{ __('Total (L)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1a1d1b]/10 dark:divide-white/10">
                    @forelse ($rows as $index => $row)
                        <tr class="{{ $row['withdrawal'] ? 'hollis-row-flag' : 'hover:bg-[#f6f6f3] dark:hover:bg-white/[0.03]' }}">
                            <td class="py-2.5 pl-5 pr-2 font-semibold text-[#1d4338] dark:text-emerald-400">{{ $row['tag_no'] }}</td>
                            <td class="px-2 py-2.5">
                                {{ $row['name'] }}
                                @if($row['withdrawal'])
                                    <span class="ml-2 rounded-full border border-[#f1cfc8] bg-[#fbefec] px-2 py-0.5 font-mono text-[10px] font-medium text-[#bf3b2b]">{{ __('Withdrawal!') }}</span>
                                @endif
                            </td>
                            <td class="px-2 py-2.5 font-mono text-[11px] uppercase text-[#7b817d]">[{{ __(ucfirst($row['status'])) }}]</td>
                            <td class="px-2 py-2.5">
                                <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.morning_qty"
                                    class="w-28 rounded-[8px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800" />
                            </td>
                            <td class="px-2 py-2.5">
                                <input type="number" step="0.1" min="0" wire:model.defer="rows.{{ $index }}.evening_qty"
                                    class="w-28 rounded-[8px] border border-[#1a1d1b]/15 bg-[#fdfdfb] text-sm dark:border-white/10 dark:bg-gray-800" />
                            </td>
                            <td class="hollis-tabular py-2.5 pl-2 pr-5 text-right font-semibold">
                                {{ number_format((float) $row['morning_qty'] + (float) $row['evening_qty'], 2) }} L
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-gray-500">{{ __('No milking animals found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
