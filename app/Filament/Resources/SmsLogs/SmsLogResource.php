<?php

namespace App\Filament\Resources\SmsLogs;

use App\Filament\Resources\SmsLogs\Pages\ManageSmsLogs;
use App\Models\SmsLog;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SmsLogResource extends Resource
{
    protected static ?string $model = SmsLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('System');
    }

    public static function getNavigationLabel(): string
    {
        return __('SMS Logs');
    }

    public static function getModelLabel(): string
    {
        return __('SMS Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('SMS Logs');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('SMS Details'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('recipient_name')->label(__('Recipient'))->default('-'),
                    TextEntry::make('recipient_phone')->label(__('Phone')),
                    TextEntry::make('category')->label(__('Category'))->badge(),
                    TextEntry::make('status')->label(__('Status'))->badge(),
                    TextEntry::make('provider')->label(__('Provider')),
                    TextEntry::make('sent_at')->label(__('Sent At'))->dateTime(),
                    TextEntry::make('message')->label(__('Message'))->columnSpanFull(),
                    TextEntry::make('provider_response')->label(__('Gateway Response'))->columnSpanFull()->default('-'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sent_at')->label(__('Time'))->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('recipient_phone')->label(__('Phone'))->searchable(),
                TextColumn::make('recipient_name')->label(__('Recipient'))->placeholder('-')->searchable(),
                TextColumn::make('category')
                    ->label(__('Category'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SmsLog::categories()[$state] ?? $state),
                TextColumn::make('message')->label(__('Message'))->limit(55)->searchable(),
                TextColumn::make('provider')->label(__('Provider'))->badge()->color('gray'),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SmsLog::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        SmsLog::STATUS_SENT => 'success',
                        SmsLog::STATUS_LOGGED => 'info',
                        default => 'danger',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('category')->label(__('Category'))->options(SmsLog::categories()),
                SelectFilter::make('status')->label(__('Status'))->options(SmsLog::statuses()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSmsLogs::route('/'),
        ];
    }
}
