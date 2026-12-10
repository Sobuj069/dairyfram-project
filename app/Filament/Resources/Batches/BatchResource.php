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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Livestock';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Poultry Batches';

    protected static ?string $recordTitleAttribute = 'batch_no';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Batch / Flock Details (মুরগি/হাঁসের ব্যাচ)')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('batch_no')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->placeholder('BR-2026-01'),
                    TextInput::make('name')->required()->maxLength(255),
                    Select::make('animal_type_id')
                        ->label('Animal Type')
                        ->options(fn () => AnimalType::where('tracking_mode', AnimalType::TRACKING_BATCH)->pluck('name', 'id'))
                        ->live()
                        ->required(),
                    Select::make('breed_id')
                        ->label('Breed')
                        ->options(fn (Get $get) => $get('animal_type_id')
                            ? Breed::where('animal_type_id', $get('animal_type_id'))->pluck('name', 'id')
                            : Breed::pluck('name', 'id'))
                        ->searchable(),
                    Select::make('batch_type')
                        ->options(Batch::batchTypes())
                        ->default('broiler')
                        ->required(),
                    Select::make('shed_id')
                        ->label('House / Shed')
                        ->relationship('shed', 'name')
                        ->searchable()
                        ->preload(),
                    DatePicker::make('start_date')->default(now())->required(),
                    TextInput::make('initial_qty')->label('Initial Qty (শুরুর সংখ্যা)')->numeric()->minValue(1)->required(),
                    TextInput::make('current_qty')->label('Current Alive (জীবিত)')->numeric()->minValue(0)->helperText('শুরুতে Initial Qty সমান রাখুন'),
                    TextInput::make('cost_per_unit')->label('Cost Per Chick/Bird')->numeric()->prefix('৳')->default(0),
                    TextInput::make('total_cost')->label('Total Chick Cost')->numeric()->prefix('৳')->default(0),
                    Select::make('status')->options(Batch::statuses())->default(Batch::STATUS_RUNNING)->required(),
                    DatePicker::make('closed_date'),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Batch KPI & Overview')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('batch_no')->badge()->color('primary'),
                    TextEntry::make('name'),
                    TextEntry::make('animalType.name')->label('Type'),
                    TextEntry::make('shed.name')->label('House')->default('-'),
                    TextEntry::make('initial_qty')->label('Initial Qty'),
                    TextEntry::make('current_qty')->label('Current Alive')->badge()->color('success'),
                    TextEntry::make('mortality_rate')
                        ->label('Mortality %')
                        ->state(fn (Batch $record): string => $record->mortalityRate().'% ('.$record->totalMortality().')')
                        ->color('danger'),
                    TextEntry::make('fcr')
                        ->label('FCR')
                        ->state(fn (Batch $record): string => $record->fcr() !== null ? (string) $record->fcr() : '-'),
                ]),
            Section::make('Batch Profit & Loss (ব্যাচ লাভ-ক্ষতি)')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('total_cost_calc')
                        ->label('Total Cost (মোট খরচ)')
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->totalCost(), 2))
                        ->color('danger'),
                    TextEntry::make('egg_income')
                        ->label('Egg Income (ডিম আয়)')
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->eggIncome(), 2))
                        ->color('info'),
                    TextEntry::make('sale_income')
                        ->label('Bird/Egg Sales (বিক্রি)')
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->saleIncome(), 2))
                        ->color('success'),
                    TextEntry::make('net_profit')
                        ->label('Net Profit / Loss')
                        ->state(fn (Batch $record): string => '৳ '.number_format($record->netProfit(), 2))
                        ->color(fn (Batch $record): string => $record->netProfit() >= 0 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('batch_no')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('animalType.name')->label('Type'),
                TextColumn::make('batch_type')->badge(),
                TextColumn::make('shed.name')->label('House')->default('-'),
                TextColumn::make('start_date')->date()->sortable(),
                TextColumn::make('initial_qty')->label('Start'),
                TextColumn::make('current_qty')->label('Alive')->badge()->color('success'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === Batch::STATUS_RUNNING ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('animal_type_id')->label('Type')->relationship('animalType', 'name'),
                SelectFilter::make('status')->options(Batch::statuses()),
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
