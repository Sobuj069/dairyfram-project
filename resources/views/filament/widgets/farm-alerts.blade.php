<x-filament-widgets::widget>
    <x-filament::section heading="Farm Alerts & Reminders (সতর্কতা ও রিমাইন্ডার)">
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg border border-red-200 bg-red-50/50 p-3 dark:border-red-900/50 dark:bg-red-950/20">
                <h4 class="font-semibold text-red-700 dark:text-red-400">Low Stock Items ({{ $lowStockItems->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($lowStockItems as $item)
                        <li>{{ $item->name }} — <strong>{{ $item->current_stock }} {{ $item->unit?->short_name }}</strong></li>
                    @empty
                        <li class="text-gray-500">All stock levels OK</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-lg border border-amber-200 bg-amber-50/50 p-3 dark:border-amber-900/50 dark:bg-amber-950/20">
                <h4 class="font-semibold text-amber-700 dark:text-amber-400">Due Vaccinations ({{ $dueVaccinations->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($dueVaccinations as $v)
                        <li>{{ $v->vaccine?->name }} ({{ $v->target?->display_name ?? '-' }}) — {{ $v->next_due_date?->format('d M') }}</li>
                    @empty
                        <li class="text-gray-500">No vaccinations due soon</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-lg border border-sky-200 bg-sky-50/50 p-3 dark:border-sky-900/50 dark:bg-sky-950/20">
                <h4 class="font-semibold text-sky-700 dark:text-sky-400">Upcoming Births ({{ $upcomingCalvings->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($upcomingCalvings as $b)
                        <li>{{ $b->animal?->tag_no }} — {{ $b->expected_calving_date?->format('d M Y') }}</li>
                    @empty
                        <li class="text-gray-500">No upcoming calvings in 14 days</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-lg border border-orange-200 bg-orange-50/50 p-3 dark:border-orange-900/50 dark:bg-orange-950/20">
                <h4 class="font-semibold text-orange-700 dark:text-orange-400">Milk/Meat Withdrawal ({{ $activeWithdrawals->count() }})</h4>
                <ul class="mt-2 space-y-1 text-xs">
                    @forelse($activeWithdrawals as $t)
                        <li>{{ $t->target?->display_name ?? '-' }} — until {{ $t->withdrawal_until?->format('d M') }}</li>
                    @empty
                        <li class="text-gray-500">No active withdrawal restrictions</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
