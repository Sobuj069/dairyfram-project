<?php

namespace App\Filament\Resources\AnimalPurchases;

use App\Filament\Resources\AnimalPurchases\Pages\CreateAnimalPurchase;
use App\Filament\Resources\AnimalPurchases\Pages\EditAnimalPurchase;
use App\Filament\Resources\AnimalPurchases\Pages\ListAnimalPurchases;
use App\Models\Animal;
use App\Models\AnimalPurchase;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\Breed;
use App\Models\Shed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AnimalPurchaseResource extends Resource
{
    protected static ?string $model = AnimalPurchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'invoice_no';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Livestock');
    }

    public static function getNavigationLabel(): string
    {
        return __('Animal Purchases');
    }

    public static function getModelLabel(): string
    {
        return __('Animal Purchase');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Animal Purchases');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Purchase Invoice'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_no')
                        ->label(__('Invoice No.'))
                        ->placeholder(__('Auto generated if empty'))
                        ->unique(ignoreRecord: true),
                    Select::make('supplier_id')
                        ->label(__('Supplier / Market'))
                        ->relationship('supplier', 'name')
                        ->searchable()
                        ->preload(),
                    DatePicker::make('purchase_date')->label(__('Purchase Date'))->default(now())->required(),
                    TextInput::make('transport_cost')->label(__('Transport Cost'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('other_cost')->label(__('Market Fee / Other Cost'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('paid_amount')->label(__('Paid Amount'))->numeric()->prefix('৳')->default(0),
                    Select::make('account_id')
                        ->label(__('Paid From Account'))
                        ->relationship('account', 'name')
                        ->preload(),
                    Textarea::make('notes')->label(__('Notes'))->columnSpan(2),
                ]),
            Section::make(__('Purchased Animals / Batches'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->label(__('Items'))
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            Select::make('animal_type_id')
                                ->label(__('Type'))
                                ->options(fn () => AnimalType::pluck('name', 'id'))
                                ->live()
                                ->afterStateUpdated(function (?string $state, Set $set): void {
                                    $type = $state ? AnimalType::find($state) : null;
                                    $set('tracking_mode', $type?->tracking_mode ?? AnimalType::TRACKING_INDIVIDUAL);
                                })
                                ->required(),
                            Select::make('breed_id')
                                ->label(__('Breed'))
                                ->options(fn (Get $get) => $get('animal_type_id')
                                    ? Breed::where('animal_type_id', $get('animal_type_id'))->pluck('name', 'id')
                                    : Breed::pluck('name', 'id'))
                                ->searchable(),
                            Select::make('shed_id')
                                ->label(__('Shed'))
                                ->options(fn () => Shed::pluck('name', 'id'))
                                ->searchable(),
                            TextInput::make('tracking_mode')
                                ->label(__('Tracking Mode'))
                                ->default(AnimalType::TRACKING_INDIVIDUAL)
                                ->readOnly(),
                            TextInput::make('tag_no')
                                ->label(__('Tag No.'))
                                ->visible(fn (Get $get) => $get('tracking_mode') !== AnimalType::TRACKING_BATCH),
                            TextInput::make('name')
                                ->label(__('Animal Name'))
                                ->visible(fn (Get $get) => $get('tracking_mode') !== AnimalType::TRACKING_BATCH),
                            Select::make('gender')
                                ->label(__('Gender'))
                                ->options(['female' => __('Female'), 'male' => __('Male')])
                                ->default('female')
                                ->visible(fn (Get $get) => $get('tracking_mode') !== AnimalType::TRACKING_BATCH),
                            Select::make('category')
                                ->label(__('Category'))
                                ->options(Animal::categories())
                                ->default('cow')
                                ->visible(fn (Get $get) => $get('tracking_mode') !== AnimalType::TRACKING_BATCH),
                            TextInput::make('weight_kg')
                                ->label(__('Weight (kg)'))
                                ->numeric()
                                ->visible(fn (Get $get) => $get('tracking_mode') !== AnimalType::TRACKING_BATCH),
                            TextInput::make('batch_no')
                                ->label(__('Batch No.'))
                                ->visible(fn (Get $get) => $get('tracking_mode') === AnimalType::TRACKING_BATCH),
                            TextInput::make('batch_name')
                                ->label(__('Batch Name'))
                                ->visible(fn (Get $get) => $get('tracking_mode') === AnimalType::TRACKING_BATCH),
                            Select::make('batch_type')
                                ->label(__('Batch Type'))
                                ->options(Batch::batchTypes())
                                ->default('broiler')
                                ->visible(fn (Get $get) => $get('tracking_mode') === AnimalType::TRACKING_BATCH),
                            TextInput::make('qty')->label(__('Qty'))->numeric()->default(1)->minValue(1)->required(),
                            TextInput::make('unit_price')->label(__('Unit Price'))->numeric()->prefix('৳')->required(),
                        ])
                        ->minItems(1)
                        ->defaultItems(1),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')->label(__('Invoice No.'))->badge()->color('primary')->searchable()->sortable(),
                TextColumn::make('supplier.name')->label(__('Supplier'))->placeholder(__('Cash / Market'))->searchable(),
                TextColumn::make('purchase_date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('items_count')->counts('items')->label(__('Lines'))->badge()->color('info')->alignCenter(),
                TextColumn::make('total_amount')->label(__('Total'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                TextColumn::make('paid_amount')->label(__('Paid'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->defaultSort('purchase_date', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnimalPurchases::route('/'),
            'create' => CreateAnimalPurchase::route('/create'),
            'edit' => EditAnimalPurchase::route('/{record}/edit'),
        ];
    }
}
