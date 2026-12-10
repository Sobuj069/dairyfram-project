<?php

namespace App\Filament\Resources\MilkRecords;

use App\Filament\Resources\MilkRecords\Pages\ManageMilkRecords;
use App\Models\Animal;
use App\Models\FarmSetting;
use App\Models\MilkRecord;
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

class MilkRecordResource extends Resource
{
    protected static ?string $model = MilkRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Milk Records (দুধ)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Milking Animal')
                ->options(fn () => Animal::living()->where('gender', 'female')->pluck('tag_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('morning_qty')->label('Morning (L)')->numeric()->default(0)->required(),
            TextInput::make('evening_qty')->label('Evening (L)')->numeric()->default(0)->required(),
            TextInput::make('fat_percent')->label('Fat %')->numeric(),
            TextInput::make('estimated_rate')
                ->label('Est. Rate / L')
                ->numeric()
                ->prefix('৳')
                ->default(fn () => FarmSetting::current()->default_milk_price),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('animal.tag_no')->label('Animal')->searchable(),
                TextColumn::make('morning_qty')->suffix(' L'),
                TextColumn::make('evening_qty')->suffix(' L'),
                TextColumn::make('total_qty')->label('Total')->suffix(' L')->weight('bold')->sortable(),
                TextColumn::make('estimated_rate')->money('BDT'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMilkRecords::route('/')];
    }
}
