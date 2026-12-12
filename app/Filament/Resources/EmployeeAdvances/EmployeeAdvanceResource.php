<?php

namespace App\Filament\Resources\EmployeeAdvances;

use App\Filament\Resources\EmployeeAdvances\Pages\ManageEmployeeAdvances;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeAdvanceResource extends Resource
{
    protected static ?string $model = EmployeeAdvance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('HR & Payroll');
    }

    public static function getNavigationLabel(): string
    {
        return __('Staff Advances');
    }

    public static function getModelLabel(): string
    {
        return __('Staff Advance');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Staff Advances');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HR);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_id')
                ->label(__('Employee'))
                ->options(fn () => Employee::where('is_active', true)->pluck('name', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('amount')->label(__('Advance Amount'))->numeric()->prefix('৳')->minValue(1)->required(),
            Select::make('account_id')->label(__('Paid From Account'))->relationship('account', 'name')->preload()->required(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('employee.name')->label(__('Employee'))->searchable(),
                TextColumn::make('amount')->label(__('Advance Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                TextColumn::make('recovered_amount')->label(__('Recovered'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT')),
                TextColumn::make('remaining')
                    ->label(__('Remaining'))
                    ->state(fn (EmployeeAdvance $record): float => $record->remainingAmount())
                    ->money('BDT')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => EmployeeAdvance::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        EmployeeAdvance::STATUS_SETTLED => 'success',
                        EmployeeAdvance::STATUS_PARTIAL => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(EmployeeAdvance::statuses()),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployeeAdvances::route('/')];
    }
}
