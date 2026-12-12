<x-filament-panels::page>
    @php
        $backups = $this->getBackups();
        $reminders = $this->getReminderSummary();
    @endphp
    <div class="h-stack">
        <div class="h-card h-toolbar">
            <div>
                <div style="font-weight:600">{{ __('Scheduled Daily Reminders') }}</div>
                <div style="font-size:13px;color:var(--h-ink-3);margin-top:4px">
                    {{ __('Due Vaccinations') }}: <strong>{{ $reminders['dueVaccinations'] }}</strong> ·
                    {{ __('Upcoming Births') }}: <strong>{{ $reminders['upcomingBirths'] }}</strong> ·
                    {{ __('Low Stock Items') }}: <strong>{{ $reminders['lowStockItems'] }}</strong> ·
                    {{ __('Expiring Items') }}: <strong>{{ $reminders['expiringItems'] }}</strong> ·
                    {{ __('Unpaid Sales') }}: <strong>{{ $reminders['unpaidSales'] }}</strong>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" wire:click="sendRemindersNow" class="h-btn-primary" style="background:#5b8a7a">{{ __('Send Reminders Now') }}</button>
                <button type="button" wire:click="createBackup" class="h-btn-primary">{{ __('Create Backup Now') }}</button>
            </div>
        </div>

        <div class="h-card" style="overflow:hidden">
            <div class="h-table-wrap">
                <table class="h-table">
                    <thead>
                        <tr>
                            <th>{{ __('Filename') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="h-right">{{ __('Size') }}</th>
                            <th class="h-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $backup)
                            <tr>
                                <td style="font-weight:600;color:#1d4338">{{ $backup['filename'] }}</td>
                                <td>{{ $backup['created_at'] }}</td>
                                <td class="h-right">{{ \Illuminate\Support\Number::fileSize($backup['size'], 1) }}</td>
                                <td class="h-right">
                                    <button type="button" wire:click="downloadBackup('{{ $backup['filename'] }}')" class="h-btn-primary" style="padding:4px 10px;font-size:12px">{{ __('Download') }}</button>
                                    <button type="button" wire:click="deleteBackup('{{ $backup['filename'] }}')" class="h-btn-primary" style="padding:4px 10px;font-size:12px;background:#bf3b2b">{{ __('Delete') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;padding:24px;color:var(--h-ink-3)">{{ __('No database backups yet. Click "Create Backup Now" to create one.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
