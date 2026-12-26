<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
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

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Customer'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ...self::baseFields(),
                        TextInput::make('email')->label(__('Email'))->email()->maxLength(255),
                        TextInput::make('opening_balance')
                            ->label(__('Opening Balance'))
                            ->helperText(__('Amount receivable from this customer'))
                            ->numeric()
                            ->prefix('৳')
                            ->default(0),
                        Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false),
                        Textarea::make('address')->label(__('Address'))->columnSpanFull(),
                        Textarea::make('note')->label(__('Notes'))->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Reusable Customer Select field with inline "+ Add Customer" modal.
     */
    public static function makeSelect(
        string $label = 'Customer',
        string $defaultType = 'retail',
        bool $useRelationship = true,
    ): Select {
        $select = Select::make('customer_id')
            ->label(__($label))
            ->searchable()
            ->noOptionsMessage(__('No customer yet — click + on the right to add one'))
            ->createOptionForm(fn (): array => self::quickFields($defaultType))
            ->createOptionModalHeading(__('Add Customer'))
            ->createOptionAction(fn (Action $action): Action => $action
                ->tooltip(__('Add Customer'))
                ->color('primary'));

        if ($useRelationship) {
            return $select
                ->relationship(
                    'customer',
                    'name',
                    fn (Builder $query): Builder => $query->where('is_active', true)->orderBy('name'),
                )
                ->preload();
        }

        return $select
            ->options(fn () => Customer::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
            ->createOptionUsing(function (array $data): int {
                $customer = Customer::create([...$data, 'is_active' => true]);

                return (int) $customer->getKey();
            });
    }

    /**
     * Compact schema used inside inline "+ Add Customer" modals.
     *
     * @return array<int, Component>
     */
    public static function quickFields(string $defaultType = 'retail'): array
    {
        return [
            Grid::make(2)->schema([
                ...self::baseFields($defaultType),
                Textarea::make('address')->label(__('Address'))->rows(2)->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Shared core customer fields used by both full and inline forms.
     *
     * @return array<int, Component>
     */
    private static function baseFields(string $defaultType = 'retail'): array
    {
        return [
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('Phone'))->tel()->maxLength(30),
            Select::make('type')->label(__('Type'))->options(Customer::types())->default($defaultType)->native(false)->required(),
        ];
    }
}
