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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedConsumptionResource extends Resource
{
    protected static ?string $model = FeedConsumption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Feed & Inventory';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Daily Feeding';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::INVENTORY_FEED);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->default(now())->required(),
            Select::make('item_id')
                ->label('Feed Item')
                ->options(fn () => Item::where('type', Item::TYPE_FEED)->where('is_active', true)->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('qty')->label('Quantity')->numeric()->minValue(0.001)->required(),
            MorphToSelect::make('target')
                ->label('Feed To (Shed / Animal / Batch)')
                ->types([
                    Type::make(Shed::class)->label('Shed (পুরো শেডে ভাগ)')->titleAttribute('name'),
                    Type::make(Animal::class)->label('Animal (নির্দিষ্ট পশু)')->titleAttribute('tag_no'),
                    Type::make(Batch::class)->label('Batch (পোল্ট্রি ব্যাচ)')->titleAttribute('batch_no'),
                ])
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('item.name')->label('Feed')->searchable(),
                TextColumn::make('qty')->numeric(2),
                TextColumn::make('target_type')
                    ->label('Target Type')
                    ->formatStateUsing(fn (string $state): string => class_basename($state))
                    ->badge(),
                TextColumn::make('target_id')
                    ->label('Target')
                    ->formatStateUsing(fn (FeedConsumption $record): string => $record->target?->display_name ?? $record->target?->name ?? '-'),
                TextColumn::make('total_cost')->money('BDT')->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedConsumptions::route('/')];
    }
}
