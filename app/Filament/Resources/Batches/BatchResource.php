<?php

namespace App\Filament\Resources\Batches;

use App\Filament\Resources\Animals\RelationManagers\CostEntriesRelationManager;
use App\Filament\Resources\Batches\Pages\CreateBatch;
use App\Filament\Resources\Batches\Pages\EditBatch;
use App\Filament\Resources\Batches\Pages\ListBatches;
use App\Filament\Resources\Batches\Pages\ViewBatch;
use App\Filament\Resources\Batches\RelationManagers\DailyRecordsRelationManager;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\Breed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'batch_no';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Livestock');
    }

    public static function getNavigationLabel(): string
    {
        return __('Poultry Batches');
    }

    public static function getModelLabel(): string
    {
        return __('Batch');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Poultry Batches');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Batch / Flock Details'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('batch_no')
                        ->label(__('Batch No.'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->placeholder('BR-2026-01'),
                    TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                    Select::make('animal_type_id')
                        ->label(__('Animal Type'))
                        ->options(fn () => AnimalType::where('tracking_mode', AnimalType::TRACKING_BATCH)->pluck('name', 'id'))
                        ->live()
                        ->required(),
                    Select::make('breed_id')
                        ->label(__('Breed'))
                        ->options(fn (Get $get) => $get('animal_type_id')
                            ? Breed::where('animal_type_id', $get('animal_type_id'))->pluck('name', 'id')
                            : Breed::pluck('name', 'id'))
                        ->searchable(),
                    Select::make('batch_type')->label(__('Batch Type'))->options(Batch::batchTypes())->default('broiler')->required(),
                    Select::make('shed_id')->label(__('House / Shed'))->relationship('shed', 'name')->searchable()->preload(),
                    DatePicker::make('start_date')->label(__('Start Date'))->default(now())->required(),
                    TextInput::make('initial_qty')->label(__('Initial Qty'))->numeric()->minValue(1)->required(),
                    TextInput::make('current_qty')->label(__('Current Alive'))->numeric()->minValue(0)->helperText(__('Initially match Initial Qty')),
                    TextInput::make('cost_per_unit')->label(__('Cost Per Bird'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('total_cost')->label(__('Total Chick Cost'))->numeric()->prefix('৳')->default(0),
                    Select::make('status')->label(__('Status'))->options(Batch::statuses())->default(Batch::STATUS_RUNNING)->required(),
                    DatePicker::make('closed_date')->label(__('Closed Date')),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Batch KPI & Overview'))
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('batch_no')->label(__('Batch No.'))->badge()->color('primary'),
                    TextEntry::make('name')->label(__('Name')),
                    TextEntry::make('animalType.name')->label(__('Type')),
                    TextEntry::make('shed.name')->label(__('House'))->default('-'),
                    TextEntry::make('initial_qty')->label(__('Initial Qty')),
                    TextEntry::make('current_qty')->label(__('Current Alive'))->badge()->color('success'),
                    TextEntry::make('mortality_rate')
                        ->label(__('Mortality %'))
                        ->state(fn (Batch $record): string => $record->mortalityRate().'% ('.$record->totalMortality().')')
                        ->color('danger'),
                    TextEntry::make('fcr')
                        ->label(__('FCR'))
                        ->state(fn (Batch $record): string => $record->fcr() !== null ? (string) $record->fcr() : '-'),
                ]),
            Section::make(__('Batch Profit & Loss'))
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('total_cost_calc')
                        ->label(__('Total Cost'))
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->totalCost(), 2))
                        ->color('danger'),
                    TextEntry::make('egg_income')
                        ->label(__('Egg Income'))
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->eggIncome(), 2))
                        ->color('info'),
                    TextEntry::make('sale_income')
                        ->label(__('Sales Income'))
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->saleIncome(), 2))
                        ->color('success'),
                    TextEntry::make('net_profit')
                        ->label(__('Net Profit / Loss'))
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->netProfit(), 2))
                        ->color(fn (Batch $record): string => $record->netProfit() >= 0 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('batch_no')->label(__('Batch No.'))->badge()->color('primary')->searchable()->sortable(),
                TextColumn::make('name')->label(__('Name'))->searchable(),
                TextColumn::make('animalType.name')->label(__('Type'))->badge()->color('info'),
                TextColumn::make('batch_type')
                    ->label(__('Category'))
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (string $state): string => Batch::batchTypes()[$state] ?? $state),
                TextColumn::make('shed.name')->label(__('House'))->placeholder('-'),
                TextColumn::make('start_date')->label(__('Start Date'))->date()->sortable(),
                TextColumn::make('initial_qty')->label(__('Start'))->alignEnd()->summarize(Sum::make()),
                TextColumn::make('current_qty')->label(__('Alive'))->badge()->color('success')->alignEnd()->summarize(Sum::make()),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Batch::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === Batch::STATUS_RUNNING ? 'success' : 'gray'),
            ])
            ->defaultSort('start_date', 'desc')
            ->filters([
                SelectFilter::make('animal_type_id')->label(__('Type'))->relationship('animalType', 'name'),
                SelectFilter::make('status')->label(__('Status'))->options(Batch::statuses()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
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
            DailyRecordsRelationManager::class,
            CostEntriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatches::route('/'),
            'create' => CreateBatch::route('/create'),
            'view' => ViewBatch::route('/{record}'),
            'edit' => EditBatch::route('/{record}/edit'),
        ];
    }
}
