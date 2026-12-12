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
use App\Services\QrCodeService;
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
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AnimalResource extends Resource
{
    protected static ?string $model = Animal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'tag_no';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Livestock');
    }

    public static function getNavigationLabel(): string
    {
        return __('Animals');
    }

    public static function getModelLabel(): string
    {
        return __('Animal');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Animals');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Identity & Classification'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('tag_no')
                        ->label(__('Tag No.'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100)
                        ->placeholder('COW-001'),
                    TextInput::make('name')->label(__('Name'))->maxLength(255),
                    Select::make('animal_type_id')
                        ->label(__('Animal Type'))
                        ->options(fn () => AnimalType::where('tracking_mode', AnimalType::TRACKING_INDIVIDUAL)->pluck('name', 'id'))
                        ->live()
                        ->required(),
                    Select::make('breed_id')
                        ->label(__('Breed'))
                        ->options(fn (Get $get) => $get('animal_type_id')
                            ? Breed::where('animal_type_id', $get('animal_type_id'))->pluck('name', 'id')
                            : Breed::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    Select::make('gender')
                        ->label(__('Gender'))
                        ->options(['female' => __('Female'), 'male' => __('Male')])
                        ->default('female')
                        ->required(),
                    Select::make('category')
                        ->label(__('Category'))
                        ->options(Animal::categories())
                        ->default('cow')
                        ->required(),
                    Select::make('shed_id')
                        ->label(__('Shed'))
                        ->relationship('shed', 'name')
                        ->searchable()
                        ->preload(),
                    DatePicker::make('birth_date')->label(__('Birth Date')),
                    TextInput::make('color')->label(__('Color'))->maxLength(80),
                    FileUpload::make('photo')->label(__('Photo'))->image()->directory('animals')->columnSpan(1),
                ]),
            Section::make(__('Origin, Status & Purchase'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Select::make('source')
                        ->label(__('Source'))
                        ->options(['purchase' => __('Purchased'), 'birth' => __('Farm Born')])
                        ->default('purchase')
                        ->live()
                        ->required(),
                    Select::make('mother_id')
                        ->label(__('Mother'))
                        ->relationship('mother', 'tag_no')
                        ->searchable()
                        ->preload(),
                    Select::make('father_id')
                        ->label(__('Father / Sire'))
                        ->relationship('father', 'tag_no')
                        ->searchable()
                        ->preload(),
                    TextInput::make('purchase_price')
                        ->label(__('Purchase Price'))
                        ->numeric()
                        ->prefix('৳')
                        ->default(0),
                    DatePicker::make('purchase_date')->label(__('Purchase Date')),
                    TextInput::make('initial_weight_kg')
                        ->label(__('Initial Weight (kg)'))
                        ->numeric()
                        ->suffix('kg'),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options(Animal::statuses())
                        ->default(Animal::STATUS_ACTIVE)
                        ->required(),
                    DatePicker::make('status_date')->label(__('Status Date'))->default(now()),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Animal Profile'))
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    ImageEntry::make('photo')->label(__('Photo'))->circular(),
                    TextEntry::make('tag_no')->label(__('Tag No.'))->badge()->color('primary'),
                    TextEntry::make('name')->label(__('Name'))->default('-'),
                    TextEntry::make('animalType.name')->label(__('Type')),
                    TextEntry::make('breed.name')->label(__('Breed'))->default('-'),
                    TextEntry::make('shed.name')->label(__('Current Shed'))->default('-'),
                    TextEntry::make('status')->label(__('Status'))->badge()->formatStateUsing(fn (string $state): string => Animal::statuses()[$state] ?? $state),
                    TextEntry::make('latest_weight')
                        ->label(__('Latest Weight'))
                        ->state(fn (Animal $record): string => ($w = $record->latestWeightKg()) !== null ? "{$w} kg" : '-'),
                    TextEntry::make('qr_tag')
                        ->label(__('QR Tag'))
                        ->html()
                        ->state(fn (Animal $record): string => '<a href="'.e(route('animals.qr-card', $record)).'" target="_blank" title="'.e(__('Print QR Tag')).'"><img src="'.e(app(QrCodeService::class)->animalQrDataUri($record)).'" alt="'.e($record->tag_no).'" style="width:92px;height:92px;border:1px solid #d5e2db;border-radius:8px;padding:4px;background:#fff" /></a>'),
                ]),
            Section::make(__('Profit & Loss Summary'))
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('total_cost')
                        ->label(__('Total Cost'))
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->totalCost(), 2))
                        ->color('danger'),
                    TextEntry::make('milk_income')
                        ->label(__('Milk Income'))
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->milkIncome(), 2))
                        ->color('info'),
                    TextEntry::make('sale_income')
                        ->label(__('Sale Income'))
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->saleIncome(), 2))
                        ->color('success'),
                    TextEntry::make('net_profit')
                        ->label(__('Net Profit / Loss'))
                        ->state(fn (Animal $record): string => '৳ '.number_format($record->netProfit(), 2))
                        ->color(fn (Animal $record): string => $record->netProfit() >= 0 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->label(__('Photo'))->circular()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tag_no')->label(__('Tag No.'))->badge()->color('primary')->searchable()->sortable(),
                TextColumn::make('name')->label(__('Name'))->searchable()->placeholder('-'),
                TextColumn::make('animalType.name')->label(__('Type'))->badge()->color('info')->sortable(),
                TextColumn::make('breed.name')->label(__('Breed'))->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('shed.name')->label(__('Shed'))->placeholder('-'),
                TextColumn::make('category')
                    ->label(__('Category'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => Animal::categories()[$state] ?? $state),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Animal::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Animal::STATUS_LACTATING, Animal::STATUS_ACTIVE => 'success',
                        Animal::STATUS_PREGNANT => 'info',
                        Animal::STATUS_SICK => 'warning',
                        Animal::STATUS_DEAD, Animal::STATUS_SLAUGHTERED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('purchase_price')
                    ->label(__('Purchase Price'))
                    ->money('BDT')
                    ->alignEnd()
                    ->summarize(Sum::make()->money('BDT'))
                    ->sortable(),
            ])
            ->defaultSort('tag_no')
            ->filters([
                SelectFilter::make('animal_type_id')->label(__('Type'))->relationship('animalType', 'name'),
                SelectFilter::make('shed_id')->label(__('Shed'))->relationship('shed', 'name'),
                SelectFilter::make('status')->label(__('Status'))->options(Animal::statuses()),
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
