<?php

namespace App\Filament\Resources\MilkUsages;

use App\Filament\Resources\MilkUsages\Pages\ManageMilkUsages;
use App\Models\MilkUsage;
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

class MilkUsageResource extends Resource
{
    protected static ?string $model = MilkUsage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Breeding & Production';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Milk Usage (ব্যবহার/নষ্ট)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->default(now())->required(),
            Select::make('usage_type')->options(MilkUsage::usageTypes())->default('calf_feeding')->required(),
            TextInput::make('qty')->label('Litres')->numeric()->suffix('L')->minValue(0.01)->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('usage_type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MilkUsage::usageTypes()[$state] ?? $state),
                TextColumn::make('qty')->suffix(' L')->sortable(),
                TextColumn::make('notes')->limit(40),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMilkUsages::route('/')];
    }
}
