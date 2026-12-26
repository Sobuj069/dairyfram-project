<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Supplier'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ...self::baseFields(),
                        TextInput::make('email')->label(__('Email'))->email()->maxLength(255),
                        TextInput::make('opening_balance')
                            ->label(__('Opening Balance'))
                            ->helperText(__('Amount payable to this supplier'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Textarea::make('address')->label(__('Address'))->columnSpanFull(),
                        Textarea::make('note')->label(__('Notes'))->columnSpanFull(),
                        Toggle::make('is_active')->label(__('Active'))->default(true),
                    ]),
            ]);
    }

    /**
     * Reusable Supplier / Market Select field with inline "+ Add" modal.
     */
    public static function makeSelect(
        string $label = 'Supplier',
        string $defaultType = 'other',
        string $modalHeading = 'Add Supplier',
    ): Select {
        return Select::make('supplier_id')
            ->label(__($label))
            ->relationship(
                'supplier',
                'name',
                fn (Builder $query): Builder => $query->where('is_active', true)->orderBy('name'),
            )
            ->searchable()
            ->preload()
            ->noOptionsMessage(__('No supplier yet — click + on the right to add one'))
            ->createOptionForm(fn (): array => self::quickFields($defaultType))
            ->createOptionModalHeading(__($modalHeading))
            ->createOptionAction(fn (Action $action): Action => $action
                ->tooltip(__($modalHeading))
                ->color('primary'));
    }

    /**
     * Compact schema used inside inline "+ Add Supplier" modals.
     *
     * @return array<int, Component>
     */
    public static function quickFields(string $defaultType = 'other'): array
    {
        return [
            Grid::make(2)->schema([
                ...self::baseFields($defaultType),
                Textarea::make('address')->label(__('Address'))->rows(2)->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Shared core supplier fields used by both full and inline forms.
     *
     * @return array<int, Component>
     */
    private static function baseFields(string $defaultType = 'other'): array
    {
        return [
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('company')->label(__('Company'))->maxLength(255),
            TextInput::make('phone')->label(__('Phone'))->tel()->maxLength(30),
            Select::make('type')->label(__('Type'))->options(Supplier::types())->default($defaultType)->native(false)->required(),
        ];
    }
}
