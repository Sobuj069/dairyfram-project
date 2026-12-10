<?php

namespace App\Filament\Resources\HeatRecords;

use App\Filament\Resources\HeatRecords\Pages\ManageHeatRecords;
use App\Models\Animal;
use App\Models\HeatRecord;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HeatRecordResource extends Resource
{
    protected static ?string $model = HeatRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Heat Logs (হিট)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Female Animal')
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('symptoms')->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('animal.tag_no')->label('Tag No.')->searchable(),
                TextColumn::make('animal.name')->label('Name')->default('-'),
                TextColumn::make('symptoms')->default('-'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHeatRecords::route('/')];
    }
}
