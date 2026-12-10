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
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TreatmentResource extends Resource
{
    protected static ?string $model = Treatment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Health');
    }

    public static function getNavigationLabel(): string
    {
        return __('Treatments');
    }

    public static function getModelLabel(): string
    {
        return __('Treatment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Treatments');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HEALTH);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Diagnosis & Doctor'))
                ->columns(3)
                ->columnSpanFull()
                ->schema([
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
                    TextInput::make('disease')->label(__('Disease'))->required()->maxLength(255),
                    TextInput::make('doctor_name')->label(__('Doctor Name'))->maxLength(255),
                    TextInput::make('doctor_fee')->label(__('Doctor Fee'))->numeric()->prefix('৳')->default(0),
                    TextInput::make('withdrawal_days')
                        ->label(__('Withdrawal Period (Days)'))
                        ->helperText(__('Days milk/meat cannot be sold'))
                        ->numeric()
                        ->default(0),
                    DatePicker::make('follow_up_date')->label(__('Follow-up Date')),
                    Select::make('status')->label(__('Status'))->options(Treatment::statuses())->default('ongoing')->required(),
                    Textarea::make('symptoms')->label(__('Symptoms'))->columnSpan(2),
                    Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
                ]),
            Section::make(__('Medicines Used'))
                ->columnSpanFull()
                ->schema([
                    Repeater::make('medicines')
                        ->label(__('Medicines'))
                        ->relationship()
                        ->columns(3)
                        ->schema([
                            Select::make('item_id')
                                ->label(__('Medicine'))
                                ->options(fn () => Item::where('type', Item::TYPE_MEDICINE)->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('qty')->label(__('Qty'))->numeric()->minValue(0.001)->required(),
                            TextInput::make('unit_cost')->label(__('Unit Cost (0 = Avg Cost)'))->numeric()->prefix('৳')->default(0),
                        ])
                        ->defaultItems(0),
                ]),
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
                    ->formatStateUsing(fn (Treatment $record): string => $record->target?->display_name ?? '-'),
                TextColumn::make('disease')->label(__('Disease'))->searchable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Treatment::statuses()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'recovered' => 'success',
                        'ongoing' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('withdrawal_until')->label(__('Withdrawal Until'))->date()->badge()->color('warning')->placeholder('-'),
                TextColumn::make('total_cost')->label(__('Total Cost'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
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
