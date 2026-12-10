<?php

namespace App\Filament\Resources\FeedConsumptions;

use App\Filament\Resources\FeedConsumptions\Pages\ManageFeedConsumptions;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\FeedConsumption;
use App\Models\Item;
use App\Models\Shed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedConsumptionResource extends Resource
{
    protected static ?string $model = FeedConsumption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Feed & Inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daily Feeding');
    }

    public static function getModelLabel(): string
    {
        return __('Feeding Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Daily Feeding');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            Select::make('item_id')
                ->label(__('Feed Item'))
                ->options(fn () => Item::where('type', Item::TYPE_FEED)->where('is_active', true)->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('qty')->label(__('Quantity'))->numeric()->minValue(0.001)->required(),
            MorphToSelect::make('target')
                ->label(__('Feed To'))
                ->types([
                    Type::make(Shed::class)->label(__('Shed (Split Across Shed)'))->titleAttribute('name'),
                    Type::make(Animal::class)->label(__('Animal (Specific)'))->titleAttribute('tag_no'),
                    Type::make(Batch::class)->label(__('Batch (Poultry / Duck)'))->titleAttribute('batch_no'),
                ])
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('item.name')->label(__('Feed'))->searchable(),
                TextColumn::make('qty')->label(__('Qty'))->numeric(2)->alignEnd(),
                TextColumn::make('target_type')
                    ->label(__('Target Type'))
                    ->formatStateUsing(fn (string $state): string => __(class_basename($state)))
                    ->badge()
                    ->color('info'),
                TextColumn::make('target_id')
                    ->label(__('Target'))
                    ->formatStateUsing(fn (FeedConsumption $record): string => $record->target?->display_name ?? $record->target?->name ?? '-'),
                TextColumn::make('total_cost')->label(__('Total Cost'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedConsumptions::route('/')];
    }
}
