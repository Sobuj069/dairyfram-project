<?php

namespace App\Filament\Resources\Farms;

use App\Filament\Resources\Farms\Pages\ManageFarms;
use App\Models\Farm;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FarmResource extends Resource
{
    protected static ?string $model = Farm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 0;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Setup');
    }

    public static function getNavigationLabel(): string
    {
        return __('Farms');
    }

    public static function getModelLabel(): string
    {
        return __('Farm');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Farms');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::ADMIN_ONLY);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Farm Name'))->required()->maxLength(255),
            TextInput::make('code')->label(__('Code'))->required()->unique(ignoreRecord: true)->maxLength(40)->placeholder('FARM-02'),
            TextInput::make('phone')->label(__('Phone'))->maxLength(30),
            TextInput::make('email')->label(__('Email'))->email()->maxLength(255),
            TextInput::make('currency_symbol')->label(__('Currency'))->default('৳')->maxLength(10)->required(),
            TextInput::make('default_milk_price')->label(__('Default Milk Price (৳ / Litre)'))->numeric()->default(70)->required(),
            TextInput::make('default_egg_price')->label(__('Default Egg Price (৳ / Piece)'))->numeric()->default(12)->required(),
            Select::make('users')
                ->label(__('Assigned Users'))
                ->relationship('users', 'name')
                ->multiple()
                ->preload()
                ->searchable()
                ->helperText(__('Leave empty to allow unrestricted users; assign users to limit their farm access.')),
            Toggle::make('is_active')->label(__('Active'))->default(true),
            Textarea::make('address')->label(__('Address'))->rows(2)->columnSpanFull(),
            Textarea::make('notes')->label(__('Notes'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('Code'))->badge()->color('primary')->sortable()->searchable(),
                TextColumn::make('name')->label(__('Farm Name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('Phone'))->placeholder('-'),
                TextColumn::make('sheds_count')->label(__('Sheds'))->counts('sheds')->alignCenter(),
                TextColumn::make('animals_count')->label(__('Animals'))->counts('animals')->alignCenter(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->defaultSort('id')
            ->recordActions([
                Action::make('switch')
                    ->label(__('Switch'))
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->url(fn (Farm $record): string => route('farm.switch', $record->id)),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFarms::route('/'),
        ];
    }
}
