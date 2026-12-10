<?php

namespace App\Filament\Resources\Deaths;

use App\Filament\Resources\Deaths\Pages\ManageDeaths;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Death;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DeathResource extends Resource
{
    protected static ?string $model = Death::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Health');
    }

    public static function getNavigationLabel(): string
    {
        return __('Mortality / Deaths');
    }

    public static function getModelLabel(): string
    {
        return __('Mortality Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Mortality / Deaths');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            MorphToSelect::make('target')
                ->label(__('Animal / Batch'))
                ->types([
                    Type::make(Animal::class)->label(__('Animal'))->titleAttribute('tag_no'),
                    Type::make(Batch::class)->label(__('Batch'))->titleAttribute('batch_no'),
                ])
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('qty')->label(__('Qty'))->numeric()->default(1)->minValue(1)->required(),
            TextInput::make('cause')->label(__('Cause'))->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('target_id')
                    ->label(__('Target'))
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (Death $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('qty')->label(__('Qty'))->badge()->color('danger')->alignEnd()->summarize(Sum::make()),
                TextColumn::make('cause')->label(__('Cause'))->searchable()->placeholder('-'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDeaths::route('/')];
    }
}
