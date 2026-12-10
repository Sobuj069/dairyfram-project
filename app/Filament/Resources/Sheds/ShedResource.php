<?php

namespace App\Filament\Resources\Sheds;

use App\Filament\Resources\Sheds\Pages\CreateShed;
use App\Filament\Resources\Sheds\Pages\EditShed;
use App\Filament\Resources\Sheds\Pages\ListSheds;
use App\Filament\Resources\Sheds\Schemas\ShedForm;
use App\Filament\Resources\Sheds\Tables\ShedsTable;
use App\Models\Shed;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShedResource extends Resource
{
    protected static ?string $model = Shed::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public static function form(Schema $schema): Schema
    {
        return ShedForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShedsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSheds::route('/'),
            'create' => CreateShed::route('/create'),
            'edit' => EditShed::route('/{record}/edit'),
        ];
    }
}
