<?php

namespace App\Filament\Resources\CapitalEntries;

use App\Filament\Resources\CapitalEntries\Pages\ManageCapitalEntries;
use App\Models\CapitalEntry;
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
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CapitalEntryResource extends Resource
{
    protected static ?string $model = CapitalEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Accounts');
    }

    public static function getNavigationLabel(): string
    {
        return __('Capital & Drawings');
    }

    public static function getModelLabel(): string
    {
        return __('Capital Entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Capital & Drawings');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::FINANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->label(__('Type'))
                ->options(CapitalEntry::types())
                ->default(CapitalEntry::TYPE_INVESTMENT)
                ->required(),
            Select::make('account_id')
                ->label(__('Account'))
                ->relationship('account', 'name')
                ->preload()
                ->required(),
            DatePicker::make('date')->label(__('Date'))->default(now())->required(),
            TextInput::make('amount')->label(__('Amount'))->numeric()->prefix('৳')->minValue(1)->required(),
            TextInput::make('partner_name')->label(__('Owner / Partner'))->maxLength(255),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(__('Date'))->date()->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CapitalEntry::types()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === CapitalEntry::TYPE_INVESTMENT ? 'success' : 'warning'),
                TextColumn::make('partner_name')->label(__('Owner / Partner'))->placeholder('-')->searchable(),
                TextColumn::make('account.name')->label(__('Account'))->badge()->color('info'),
                TextColumn::make('amount')->label(__('Amount'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('Type'))->options(CapitalEntry::types()),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCapitalEntries::route('/')];
    }
}
