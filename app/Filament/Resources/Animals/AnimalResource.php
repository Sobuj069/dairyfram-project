<?php

namespace App\Filament\Resources\Animals;

use App\Filament\Resources\Animals\Pages\CreateAnimal;
use App\Filament\Resources\Animals\Pages\EditAnimal;
use App\Filament\Resources\Animals\Pages\ListAnimals;
use App\Filament\Resources\Animals\Pages\ViewAnimal;
use App\Filament\Resources\Animals\RelationManagers\CostEntriesRelationManager;
use App\Filament\Resources\Animals\RelationManagers\MilkRecordsRelationManager;
use App\Filament\Resources\Animals\RelationManagers\TransfersRelationManager;
use App\Filament\Resources\Animals\RelationManagers\WeightsRelationManager;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Breed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AnimalResource extends Resource
{
    protected static ?string $model = Animal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Livestock';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'tag_no';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity & Classification')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('tag_no')
                        ->label('Tag No.')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100)
                        ->placeholder('COW-001'),
                    TextInput::make('name')->maxLength(255),
                    Select::make('animal_type_id')
                        ->label('Animal Type')
                        ->options(fn () => AnimalType::where('tracking_mode', AnimalType::TRACKING_INDIVIDUAL)->pluck('name', 'id'))
                        ->live()
                        ->required(),
                    Select::make('breed_id')
                        ->label('Breed (জাত)')
                        ->options(fn (Get $get) => $get('animal_type_id')
                            ? Breed::where('animal_type_id', $get('animal_type_id'))->pluck('name', 'id')
                            : Breed::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    Select::make('gender')
                        ->options(['female' => 'Female (স্ত্রী)', 'male' => 'Male (পুরুষ)'])
                        ->default('female')
                        ->required(),
                    Select::make('category')
                        ->options(Animal::categories())
                        ->default('cow')
                        ->required(),
                    Select::make('shed_id')
                        ->label('Shed (শেড)')
                        ->relationship('shed', 'name')
                        ->searchable()
                        ->preload(),
                    DatePicker::make('birth_date')->label('Birth Date'),
                    TextInput::make('color')->maxLength(80),
                    FileUpload::make('photo')->image()->directory('animals')->columnSpan(1),
                ]),
            Section::make('Origin, Status & Purchase')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Select::make('source')
                        ->options(['purchase' => 'Purchased (ক্রয়)', 'birth' => 'Farm Born (ফার্মে জন্ম)'])
                        ->default('purchase')
                        ->live()
                        ->required(),
                    Select::make('mother_id')
                        ->label('Mother')
                        ->relationship('mother', 'tag_no')
                        ->searchable()
                        ->preload(),
                    Select::make('father_id')
                        ->label('Father / Sire')
                        ->relationship('father', 'tag_no')
                        ->searchable()
                        ->preload(),
                    TextInput::make('purchase_price')
                        ->label('Purchase Price')
                        ->numeric()
                        ->prefix('৳')
                        ->default(0),
                    DatePicker::make('purchase_date')->label('Purchase Date'),
                    TextInput::make('initial_weight_kg')
                        ->label('Initial Weight (kg)')
                        ->numeric()
                        ->suffix('kg'),
                    Select::make('status')
                        ->options(Animal::statuses())
                        ->default(Animal::STATUS_ACTIVE)
                        ->required(),
                    DatePicker::make('status_date')->default(now()),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Animal Profile')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    ImageEntry::make('photo')->circular(),
                    TextEntry::make('tag_no')->label('Tag No.')->badge()->color('primary'),
                    TextEntry::make('name')->default('-'),
                    TextEntry::make('animalType.name')->label('Type'),
                    TextEntry::make('breed.name')->label('Breed')->default('-'),
                    TextEntry::make('shed.name')->label('Current Shed')->default('-'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('latest_weight')
                        ->label('Latest Weight')
                        ->state(fn (Animal $record): string => ($w = $record->latestWeightKg()) !== null ? "{$w} kg" : '-'),
                ]),
            Section::make('A-to-Z Profit & Loss Summary (লাভ-ক্ষতি)')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('total_cost')
                        ->label('Total Cost (মোট খরচ)')
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->totalCost(), 2))
                        ->color('danger'),
                    TextEntry::make('milk_income')
                        ->label('Milk Income (দুধ আয়)')
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->milkIncome(), 2))
                        ->color('info'),
                    TextEntry::make('sale_income')
                        ->label('Sale Income (বিক্রয় আয়)')
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->saleIncome(), 2))
                        ->color('success'),
                    TextEntry::make('net_profit')
                        ->label('Net Profit / Loss')
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->netProfit(), 2))
                        ->color(fn (Animal $record): string => $record->netProfit() >= 0 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->circular(),
                TextColumn::make('tag_no')->label('Tag No.')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->default('-'),
                TextColumn::make('animalType.name')->label('Type')->sortable(),
                TextColumn::make('breed.name')->label('Breed')->default('-'),
                TextColumn::make('shed.name')->label('Shed')->default('-'),
                TextColumn::make('category')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Animal::STATUS_LACTATING, Animal::STATUS_ACTIVE => 'success',
                        Animal::STATUS_PREGNANT => 'info',
                        Animal::STATUS_SICK => 'warning',
                        Animal::STATUS_DEAD, Animal::STATUS_SLAUGHTERED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('purchase_price')->money('BDT')->sortable(),
            ])
            ->filters([
                SelectFilter::make('animal_type_id')->label('Type')->relationship('animalType', 'name'),
                SelectFilter::make('shed_id')->label('Shed')->relationship('shed', 'name'),
                SelectFilter::make('status')->options(Animal::statuses()),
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
            WeightsRelationManager::class,
            TransfersRelationManager::class,
            MilkRecordsRelationManager::class,
            CostEntriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnimals::route('/'),
            'create' => CreateAnimal::route('/create'),
            'view' => ViewAnimal::route('/{record}'),
            'edit' => EditAnimal::route('/{record}/edit'),
        ];
    }
}
