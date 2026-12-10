<x-filament-widgets::widget>
    <x-filament::section :heading="__('Farm Alerts & Reminders')">
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-rose-200 border-t-4 border-t-rose-500 bg-rose-50/60 p-3 dark:border-rose-900/50 dark:bg-rose-950/20">
                <h4 class="font-semibold text-rose-700 dark:text-rose-400">{{ __('Low Stock Items') }} ({{ $lowStockItems->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($lowStockItems as $item)
                        <li>{{ $item->name }} — <strong>{{ $item->current_stock }} {{ $item->unit?->short_name }}</strong></li>
                    @empty
                        <li class="text-gray-500">{{ __('All stock levels OK') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-amber-200 border-t-4 border-t-amber-500 bg-amber-50/60 p-3 dark:border-amber-900/50 dark:bg-amber-950/20">
                <h4 class="font-semibold text-amber-700 dark:text-amber-400">{{ __('Due Vaccinations') }} ({{ $dueVaccinations->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($dueVaccinations as $v)
                        <li>{{ $v->vaccine?->name }} ({{ $v->target?->display_name ?? '-' }}) — {{ $v->next_due_date?->format('d M') }}</li>
                    @empty
                        <li class="text-gray-500">{{ __('No vaccinations due soon') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-sky-200 border-t-4 border-t-sky-500 bg-sky-50/60 p-3 dark:border-sky-900/50 dark:bg-sky-950/20">
                <h4 class="font-semibold text-sky-700 dark:text-sky-400">{{ __('Upcoming Births') }} ({{ $upcomingCalvings->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($upcomingCalvings as $b)
                        <li>{{ $b->animal?->tag_no }} — {{ $b->expected_calving_date?->format('d M Y') }}</li>
                    @empty
                        <li class="text-gray-500">{{ __('No upcoming births in 14 days') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-orange-200 border-t-4 border-t-orange-500 bg-orange-50/60 p-3 dark:border-orange-900/50 dark:bg-orange-950/20">
                <h4 class="font-semibold text-orange-700 dark:text-orange-400">{{ __('Milk/Meat Withdrawal') }} ({{ $activeWithdrawals->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($activeWithdrawals as $t)
                        <li>{{ $t->target?->display_name ?? '-' }} — {{ __('until') }} {{ $t->withdrawal_until?->format('d M') }}</li>
                    @empty
                        <li class="text-gray-500">{{ __('No active withdrawal restrictions') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
