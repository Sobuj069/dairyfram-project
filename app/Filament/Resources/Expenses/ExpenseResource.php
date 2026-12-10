<?php

namespace App\Filament\Resources\Expenses;

use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\Expense;
use App\Models\Shed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Sales & Finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('Expenses');
    }

    public static function getModelLabel(): string
    {
        return __('Expense');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Expenses');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('expense_category_id')->label(__('Category'))->relationship('category', 'name')->preload()->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('title')->label(__('Title'))->required()->maxLength(255),
            TextInput::make('amount')->label(__('Amount'))->numeric()->prefix('৳')->minValue(0.01)->required(),
            Select::make('account_id')->label(__('Paid From Account'))->relationship('account', 'name')->preload()->required(),
            Select::make('allocation_type')
                ->label(__('Cost Allocation'))
                ->options(Expense::allocationTypes())
                ->default('farm_overhead')
                ->live()
                ->required(),
            Select::make('allocation_id')
                ->label(__('Allocation Target'))
                ->options(function (Get $get): array {
                    return match ($get('allocation_type')) {
                        'shed' => Shed::pluck('name', 'id')->all(),
                        'animal_type' => AnimalType::pluck('name', 'id')->all(),
                        'animal' => Animal::living()->pluck('tag_no', 'id')->all(),
                        'batch' => Batch::where('status', Batch::STATUS_RUNNING)->pluck('batch_no', 'id')->all(),
                        default => [],
                    };
                })
                ->searchable()
                ->visible(fn (Get $get): bool => $get('allocation_type') !== 'farm_overhead')
                ->required(fn (Get $get): bool => $get('allocation_type') !== 'farm_overhead'),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('category.name')->label(__('Category'))->badge()->color('info'),
                TextColumn::make('title')->label(__('Title'))->searchable(),
                TextColumn::make('allocation_type')
                    ->label(__('Allocation'))
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (string $state): string => Expense::allocationTypes()[$state] ?? $state),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('gray'),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('expense_category_id')->label(__('Category'))->relationship('category', 'name'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExpenses::route('/')];
    }
}
