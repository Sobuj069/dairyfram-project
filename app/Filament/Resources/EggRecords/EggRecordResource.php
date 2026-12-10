<?php

namespace App\Filament\Resources\EggRecords;

use App\Filament\Resources\EggRecords\Pages\ManageEggRecords;
use App\Models\Batch;
use App\Models\EggRecord;
use App\Models\FarmSetting;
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

class EggRecordResource extends Resource
{
    protected static ?string $model = EggRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Egg Collection (ডিম)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('batch_id')
                ->label('Poultry / Duck Batch')
                ->options(fn () => Batch::where('status', Batch::STATUS_RUNNING)->pluck('batch_no', 'id'))
                ->searchable()
                ->required(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('good_qty')->label('Good Eggs')->numeric()->default(0)->required(),
            TextInput::make('broken_qty')->label('Broken Eggs')->numeric()->default(0)->required(),
            TextInput::make('estimated_rate')
                ->label('Est. Rate / Egg')
                ->numeric()
                ->prefix('৳')
                ->default(fn () => FarmSetting::current()->default_egg_price),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('batch.batch_no')->label('Batch')->searchable(),
                TextColumn::make('good_qty')->label('Good')->color('success'),
                TextColumn::make('broken_qty')->label('Broken')->color('danger'),
                TextColumn::make('total_qty')->label('Total')->weight('bold'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEggRecords::route('/')];
    }
}
