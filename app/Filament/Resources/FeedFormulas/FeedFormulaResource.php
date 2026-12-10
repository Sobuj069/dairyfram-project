<?php

namespace App\Filament\Resources\FeedFormulas;

use App\Filament\Resources\FeedFormulas\Pages\CreateFeedFormula;
use App\Filament\Resources\FeedFormulas\Pages\EditFeedFormula;
use App\Filament\Resources\FeedFormulas\Pages\ListFeedFormulas;
use App\Models\FeedFormula;
use App\Models\Item;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedFormulaResource extends Resource
{
    protected static ?string $model = FeedFormula::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Feed Formulas');
    }

    public static function getModelLabel(): string
    {
        return __('Feed Formula');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Feed Formulas');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Feed Formula'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->label(__('Name'))->required()->unique(ignoreRecord: true),
                    Select::make('output_item_id')
                        ->label(__('Output Mixed Feed Item'))
                        ->options(fn () => Item::where('type', Item::TYPE_FEED)->pluck('name', 'id'))
                        ->searchable()
                        ->helperText(__('Stock of this item increases when mixing')),
                    Select::make('animal_type_id')->label(__('For Animal Type'))->relationship('animalType', 'name'),
                    Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
            Section::make(__('Ingredients (Total 100%)'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->label(__('Ingredients'))
                        ->relationship()
                        ->columns(2)
                        ->schema([
                            Select::make('item_id')
                                ->label(__('Raw Feed Item'))
                                ->options(fn () => Item::where('type', Item::TYPE_FEED)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('percentage')->label(__('Percentage'))->numeric()->suffix('%')->minValue(0.01)->maxValue(100)->required(),
                        ])
                        ->minItems(1)
                        ->defaultItems(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable(),
                TextColumn::make('outputItem.name')->label(__('Output Item'))->placeholder('-'),
                TextColumn::make('animalType.name')->label(__('For'))->badge()->color('info')->placeholder(__('All')),
                TextColumn::make('items_count')->counts('items')->label(__('Ingredients'))->badge()->color('warning')->alignCenter(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedFormulas::route('/'),
            'create' => CreateFeedFormula::route('/create'),
            'edit' => EditFeedFormula::route('/{record}/edit'),
        ];
    }
}
