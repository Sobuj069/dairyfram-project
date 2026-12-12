<?php

namespace App\Filament\Resources\SmsLogs\Pages;

use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Services\SmsService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageSmsLogs extends ManageRecords
{
    protected static string $resource = SmsLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestSms')
                ->label(__('Send SMS'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->form([
                    TextInput::make('recipient_phone')->label(__('Phone'))->required()->maxLength(40),
                    TextInput::make('recipient_name')->label(__('Recipient Name'))->maxLength(120),
                    Textarea::make('message')->label(__('Message'))->required()->rows(3)->maxLength(500),
                ])
                ->action(function (array $data): void {
                    $log = app(SmsService::class)->send(
                        $data['recipient_phone'],
                        $data['message'],
                        'manual',
                        $data['recipient_name'] ?? null
                    );

                    Notification::make()
                        ->title(__('SMS status: :status', ['status' => $log->status]))
                        ->success()
                        ->send();
                }),
        ];
    }
}
