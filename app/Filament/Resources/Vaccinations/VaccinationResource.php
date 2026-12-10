<?php

namespace App\Filament\Resources\Vaccinations;

use App\Filament\Resources\Vaccinations\Pages\ManageVaccinations;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Item;
use App\Models\Vaccination;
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

class VaccinationResource extends Resource
{
    protected static ?string $model = Vaccination::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Health';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Vaccinations (টিকা)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('vaccine_id')->label('Vaccine')->relationship('vaccine', 'name')->searchable()->preload()->required(),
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
            Select::make('item_id')
                ->label('Vaccine Stock Item (optional)')
                ->options(fn () => Item::where('type', Item::TYPE_MEDICINE)->pluck('name', 'id'))
                ->searchable(),
            TextInput::make('qty_used')->numeric()->default(0),
            DatePicker::make('date')->default(now())->required(),
            DatePicker::make('next_due_date')->label('Next Due Date'),
            TextInput::make('cost')->numeric()->prefix('৳')->default(0),
            TextInput::make('administered_by')->maxLength(255),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('vaccine.name')->searchable(),
                TextColumn::make('target_id')
                    ->label('Target')
                    ->formatStateUsing(fn (Vaccination $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('next_due_date')->date()->color('warning')->default('-'),
                TextColumn::make('cost')->money('BDT'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVaccinations::route('/')];
    }
}
