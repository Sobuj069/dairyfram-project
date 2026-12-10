<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('HR & Payroll');
    }

    public static function getNavigationLabel(): string
    {
        return __('Employees');
    }

    public static function getModelLabel(): string
    {
        return __('Employee');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Employees');
    }

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HR);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__('Phone'))->tel()->maxLength(30),
            TextInput::make('designation')->label(__('Designation'))->required()->maxLength(100),
            Select::make('shed_id')->label(__('Assigned Shed'))->relationship('shed', 'name')->helperText(__('Salary allocates to this shed')),
            DatePicker::make('join_date')->label(__('Join Date'))->default(now()),
            TextInput::make('monthly_salary')->label(__('Monthly Salary'))->numeric()->prefix('৳')->default(0)->required(),
            Toggle::make('is_active')->label(__('Active'))->default(true),
            Textarea::make('notes')->label(__('Notes'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable(),
                TextColumn::make('designation')->label(__('Designation'))->badge()->color('info'),
                TextColumn::make('phone')->label(__('Phone'))->placeholder('-'),
                TextColumn::make('shed.name')->label(__('Shed'))->placeholder(__('All Farm')),
                TextColumn::make('monthly_salary')->label(__('Monthly Salary'))->money('BDT')->alignEnd()->summarize(Sum::make()->money('BDT'))->sortable(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployees::route('/')];
    }
}
