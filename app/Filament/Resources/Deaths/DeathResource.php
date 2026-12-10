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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DeathResource extends Resource
{
    protected static ?string $model = Death::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Health';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Mortality / Deaths';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            MorphToSelect::make('target')
                ->label('Animal / Batch')
                ->types([
                    Type::make(Animal::class)->label('Animal')->titleAttribute('tag_no'),
                    Type::make(Batch::class)->label('Batch')->titleAttribute('batch_no'),
                ])
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            DatePicker::make('date')->default(now())->required(),
            TextInput::make('qty')->numeric()->default(1)->minValue(1)->required(),
            TextInput::make('cause')->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('target_id')
                    ->label('Target')
                    ->formatStateUsing(fn (Death $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('qty')->color('danger'),
                TextColumn::make('cause')->searchable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDeaths::route('/')];
    }
}
