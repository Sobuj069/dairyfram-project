<?php

namespace App\Filament\Resources\Treatments;

use App\Filament\Resources\Treatments\Pages\CreateTreatment;
use App\Filament\Resources\Treatments\Pages\EditTreatment;
use App\Filament\Resources\Treatments\Pages\ListTreatments;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Item;
use App\Models\Treatment;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TreatmentResource extends Resource
{
    protected static ?string $model = Treatment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Health';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Treatments (চিকিৎসা)';

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Diagnosis & Doctor (চিকিৎসা)')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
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
                    TextInput::make('disease')->required()->maxLength(255),
                    TextInput::make('doctor_name')->maxLength(255),
                    TextInput::make('doctor_fee')->numeric()->prefix('৳')->default(0),
                    TextInput::make('withdrawal_days')
                        ->label('Withdrawal Period (days)')
                        ->helperText('কতদিন দুধ/মাংস বিক্রি নিষেধ')
                        ->numeric()
                        ->default(0),
                    DatePicker::make('follow_up_date'),
                    Select::make('status')->options(Treatment::statuses())->default('ongoing')->required(),
                    Textarea::make('symptoms')->columnSpan(2),
                    Textarea::make('notes')->columnSpanFull(),
                ]),
            Section::make('Medicines Used (ওষুধ)')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('medicines')
                        ->relationship()
                        ->columns(3)
                        ->schema([
                            Select::make('item_id')
                                ->label('Medicine')
                                ->options(fn () => Item::where('type', Item::TYPE_MEDICINE)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('qty')->numeric()->minValue(0.001)->required(),
                            TextInput::make('unit_cost')->label('Unit Cost (0 = Avg Cost)')->numeric()->prefix('৳')->default(0),
                        ])
                        ->defaultItems(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('target_id')
                    ->label('Target')
                    ->formatStateUsing(fn (Treatment $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('disease')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('withdrawal_until')->date()->label('Withdrawal Until')->color('warning')->default('-'),
                TextColumn::make('total_cost')->money('BDT')->sortable(),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTreatments::route('/'),
            'create' => CreateTreatment::route('/create'),
            'edit' => EditTreatment::route('/{record}/edit'),
        ];
    }
}
