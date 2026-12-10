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

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Feed Formula (দানাদার মিক্স ফর্মুলা)')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->required()->unique(ignoreRecord: true),
                    Select::make('output_item_id')
                        ->label('Output Mixed Feed Item')
                        ->options(fn () => Item::where('type', Item::TYPE_FEED)->pluck('name', 'id'))
                        ->searchable()
                        ->helperText('মিক্স বানালে এই আইটেমের স্টক বাড়বে'),
                    Select::make('animal_type_id')->label('For Animal Type')->relationship('animalType', 'name'),
                    Toggle::make('is_active')->default(true)->inline(false),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
            Section::make('Ingredients (মোট ১০০% হওয়া উচিত)')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(2)
                        ->schema([
                            Select::make('item_id')
                                ->label('Raw Feed Item')
                                ->options(fn () => Item::where('type', Item::TYPE_FEED)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('percentage')->numeric()->suffix('%')->minValue(0.01)->maxValue(100)->required(),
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
                TextColumn::make('name')->searchable(),
                TextColumn::make('outputItem.name')->label('Output Item')->default('-'),
                TextColumn::make('animalType.name')->label('For')->default('All'),
                TextColumn::make('items_count')->counts('items')->label('Ingredients'),
                IconColumn::make('is_active')->boolean(),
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
