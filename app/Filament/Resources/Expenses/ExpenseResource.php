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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Finance';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Expenses (খরচ)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('expense_category_id')->label('Category')->relationship('category', 'name')->preload()->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('amount')->numeric()->prefix('৳')->minValue(0.01)->required(),
            Select::make('account_id')->label('Paid From')->relationship('account', 'name')->preload()->required(),
            Select::make('allocation_type')
                ->label('Cost Allocation')
                ->options(Expense::allocationTypes())
                ->default('farm_overhead')
                ->live()
                ->required(),
            Select::make('allocation_id')
                ->label('Allocation Target')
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
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('category.name')->label('Category')->badge(),
                TextColumn::make('title')->searchable(),
                TextColumn::make('allocation_type')
                    ->label('Allocation')
                    ->formatStateUsing(fn (string $state): string => Expense::allocationTypes()[$state] ?? $state),
                TextColumn::make('account.name')->label('Account'),
                TextColumn::make('amount')->money('BDT')->sortable(),
            ])
            ->filters([
                SelectFilter::make('expense_category_id')->relationship('category', 'name'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExpenses::route('/')];
    }
}
