<?php

namespace App\Filament\Resources\QurbaniAnimals;

use App\Filament\Resources\QurbaniAnimals\Pages\ManageQurbaniAnimals;
use App\Models\Account;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\QurbaniAnimal;
use App\Services\QurbaniService;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class QurbaniAnimalResource extends Resource
{
    protected static ?string $model = QurbaniAnimal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Qurbani');
    }

    public static function getModelLabel(): string
    {
        return __('Qurbani Animal');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Qurbani Sales');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('season_year')
                ->label(__('Season Year'))
                ->numeric()
                ->default((int) now()->year)
                ->required(),
            TextInput::make('season_label')
                ->label(__('Season Label'))
                ->default('Qurbani '.now()->year)
                ->maxLength(80),
            Select::make('animal_id')
                ->label(__('Animal'))
                ->options(fn () => Animal::query()
                    ->living()
                    ->orderBy('tag_no')
                    ->get()
                    ->mapWithKeys(fn (Animal $a): array => [$a->id => $a->display_name]))
                ->searchable()
                ->required(),
            TextInput::make('teeth_count')
                ->label(__('Teeth / Age'))
                ->placeholder('2 Dant / 4 Dant')
                ->maxLength(40),
            TextInput::make('live_weight_kg')
                ->label(__('Live Weight (kg)'))
                ->numeric()
                ->suffix('kg'),
            TextInput::make('asking_price')
                ->label(__('Asking Price'))
                ->numeric()
                ->prefix('৳')
                ->default(0)
                ->required(),
            TextInput::make('min_price')
                ->label(__('Minimum Price'))
                ->numeric()
                ->prefix('৳')
                ->default(0),
            Textarea::make('notes')
                ->label(__('Notes'))
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('season_year')->label(__('Year'))->sortable()->alignCenter(),
                TextColumn::make('animal.tag_no')->label(__('Tag No.'))->badge()->color('primary')->searchable()->sortable(),
                TextColumn::make('animal.name')->label(__('Name'))->placeholder('-')->searchable(),
                TextColumn::make('teeth_count')->label(__('Teeth / Age'))->placeholder('-'),
                TextColumn::make('live_weight_kg')->label(__('Weight (kg)'))->numeric(1)->placeholder('-')->alignEnd(),
                TextColumn::make('asking_price')->label(__('Asking Price'))->money('BDT')->alignEnd()->sortable(),
                TextColumn::make('agreed_price')->label(__('Agreed Price'))->money('BDT')->alignEnd(),
                TextColumn::make('advance_amount')->label(__('Advance Paid'))->money('BDT')->alignEnd(),
                TextColumn::make('due')
                    ->label(__('Due'))
                    ->state(fn (QurbaniAnimal $record): float => $record->dueAmount())
                    ->money('BDT')
                    ->alignEnd(),
                TextColumn::make('est_profit')
                    ->label(__('Est. Profit'))
                    ->state(fn (QurbaniAnimal $record): float => $record->estimatedProfit())
                    ->money('BDT')
                    ->color(fn (QurbaniAnimal $record): string => $record->estimatedProfit() >= 0 ? 'success' : 'danger')
                    ->alignEnd(),
                TextColumn::make('customer.name')->label(__('Buyer'))->placeholder('-')->searchable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => QurbaniAnimal::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        QurbaniAnimal::STATUS_AVAILABLE => 'info',
                        QurbaniAnimal::STATUS_BOOKED => 'warning',
                        QurbaniAnimal::STATUS_SOLD => 'success',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(QurbaniAnimal::statuses()),
            ])
            ->recordActions([
                Action::make('bookBuyer')
                    ->label(__('Book Buyer'))
                    ->icon(Heroicon::OutlinedBookmark)
                    ->color('warning')
                    ->visible(fn (QurbaniAnimal $record): bool => in_array($record->status, [QurbaniAnimal::STATUS_AVAILABLE, QurbaniAnimal::STATUS_CANCELLED], true))
                    ->form(fn (QurbaniAnimal $record): array => [
                        Select::make('customer_id')
                            ->label(__('Buyer'))
                            ->options(fn () => Customer::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('agreed_price')
                            ->label(__('Agreed Price'))
                            ->numeric()
                            ->prefix('৳')
                            ->default((float) $record->asking_price)
                            ->required(),
                        TextInput::make('advance_amount')
                            ->label(__('Advance / Baina'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0)
                            ->required(),
                        Select::make('account_id')
                            ->label(__('Received To Account'))
                            ->options(fn () => Account::where('is_active', true)->pluck('name', 'id'))
                            ->required(fn (Get $get): bool => (float) $get('advance_amount') > 0),
                        DatePicker::make('booking_date')->label(__('Booking Date'))->default(now())->required(),
                        Textarea::make('notes')->label(__('Notes'))->rows(2),
                    ])
                    ->action(function (QurbaniAnimal $record, array $data): void {
                        app(QurbaniService::class)->book(
                            $record,
                            (int) $data['customer_id'],
                            (float) $data['agreed_price'],
                            (float) $data['advance_amount'],
                            isset($data['account_id']) ? (int) $data['account_id'] : null,
                            $data['booking_date'] ?? null,
                            $data['notes'] ?? null
                        );

                        Notification::make()->title(__('Qurbani animal booked'))->success()->send();
                    }),
                Action::make('deliverAndInvoice')
                    ->label(__('Deliver & Invoice'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (QurbaniAnimal $record): bool => in_array($record->status, [QurbaniAnimal::STATUS_AVAILABLE, QurbaniAnimal::STATUS_BOOKED], true))
                    ->form(fn (QurbaniAnimal $record): array => [
                        TextInput::make('final_payment')
                            ->label(__('Final Payment Received'))
                            ->numeric()
                            ->prefix('৳')
                            ->default($record->dueAmount())
                            ->required(),
                        Select::make('account_id')
                            ->label(__('Received To Account'))
                            ->options(fn () => Account::where('is_active', true)->pluck('name', 'id'))
                            ->default($record->account_id),
                        DatePicker::make('delivery_date')->label(__('Delivery Date'))->default(now())->required(),
                    ])
                    ->action(function (QurbaniAnimal $record, array $data): void {
                        $sale = app(QurbaniService::class)->deliverAndInvoice(
                            $record,
                            (float) ($data['final_payment'] ?? 0),
                            isset($data['account_id']) ? (int) $data['account_id'] : null,
                            $data['delivery_date'] ?? null
                        );

                        Notification::make()
                            ->title(__('Generated invoice :invoice', ['invoice' => $sale->invoice_no]))
                            ->success()
                            ->send();
                    }),
                Action::make('cancelBooking')
                    ->label(__('Cancel Booking'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (QurbaniAnimal $record): bool => $record->status === QurbaniAnimal::STATUS_BOOKED)
                    ->action(function (QurbaniAnimal $record): void {
                        app(QurbaniService::class)->cancelBooking($record);
                        Notification::make()->title(__('Qurbani booking cancelled'))->warning()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (QurbaniAnimal $record): bool => $record->status !== QurbaniAnimal::STATUS_SOLD),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageQurbaniAnimals::route('/'),
        ];
    }
}
