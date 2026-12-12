<?php

namespace App\Filament\Resources\Loans;

use App\Filament\Resources\Loans\Pages\CreateLoan;
use App\Filament\Resources\Loans\Pages\EditLoan;
use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Filament\Resources\Loans\Pages\ViewLoan;
use App\Filament\Resources\Loans\RelationManagers\PaymentsRelationManager;
use App\Models\Account;
use App\Models\Loan;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class LoanResource extends Resource
{
    protected static ?string $model = Loan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Accounts');
    }

    public static function getNavigationLabel(): string
    {
        return __('Loans');
    }

    public static function getModelLabel(): string
    {
        return __('Loan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Loans');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Loan Details'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('lender_name')->label(__('Lender / Bank'))->required()->maxLength(255),
                    Select::make('account_id')->label(__('Received To Account'))->relationship('account', 'name')->preload()->required(),
                    DatePicker::make('loan_date')->label(__('Loan Date'))->default(now())->required(),
                    DatePicker::make('due_date')->label(__('Due Date')),
                    TextInput::make('principal_amount')->label(__('Principal Amount'))->numeric()->prefix('৳')->minValue(1)->required(),
                    TextInput::make('interest_rate')->label(__('Interest Rate (%)'))->numeric()->suffix('%')->default(0),
                    Select::make('status')->label(__('Status'))->options(Loan::statuses())->default(Loan::STATUS_ACTIVE)->required(),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Loan Summary'))
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('lender_name')->label(__('Lender / Bank')),
                    TextEntry::make('loan_date')->label(__('Loan Date'))->date(),
                    TextEntry::make('account.name')->label(__('Account')),
                    TextEntry::make('status')->label(__('Status'))->badge(),
                    TextEntry::make('principal_amount')->label(__('Principal'))->money('BDT'),
                    TextEntry::make('paid_amount')->label(__('Paid'))->money('BDT'),
                    TextEntry::make('remaining')
                        ->label(__('Remaining'))
                        ->state(fn (Loan $record): float => $record->remainingPrincipal())
                        ->money('BDT')
                        ->color('danger'),
                    TextEntry::make('interest_rate')->label(__('Interest Rate (%)'))->suffix('%'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('loan_date')->label(__('Loan Date'))->date()->sortable(),
                TextColumn::make('lender_name')->label(__('Lender / Bank'))->searchable(),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
                TextColumn::make('principal_amount')->label(__('Principal'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                TextColumn::make('paid_amount')->label(__('Paid'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT')),
                TextColumn::make('remaining')
                    ->label(__('Remaining'))
                    ->state(fn (Loan $record): float => $record->remainingPrincipal())
                    ->money('BDT')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Loan::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === Loan::STATUS_CLOSED ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(Loan::statuses()),
            ])
            ->defaultSort('loan_date', 'desc')
            ->recordActions([
                Action::make('repay')
                    ->label(__('Repay'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->visible(fn (Loan $record): bool => $record->status === Loan::STATUS_ACTIVE)
                    ->schema([
                        Select::make('account_id')
                            ->label(__('Paid From Account'))
                            ->options(fn () => Account::where('is_active', true)->pluck('name', 'id'))
                            ->required(),
                        DatePicker::make('payment_date')->label(__('Payment Date'))->default(now())->required(),
                        TextInput::make('principal_paid')
                            ->label(__('Principal Paid'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(fn (Loan $record): float => $record->remainingPrincipal())
                            ->required(),
                        TextInput::make('interest_paid')->label(__('Interest Paid'))->numeric()->prefix('৳')->default(0),
                        Textarea::make('notes')->label(__('Notes')),
                    ])
                    ->action(function (array $data, Loan $record): void {
                        $record->payments()->create($data);
                        Notification::make()->title(__('Loan payment recorded'))->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLoans::route('/'),
            'create' => CreateLoan::route('/create'),
            'view' => ViewLoan::route('/{record}'),
            'edit' => EditLoan::route('/{record}/edit'),
        ];
    }
}
