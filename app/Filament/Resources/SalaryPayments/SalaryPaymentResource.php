<?php

namespace App\Filament\Resources\SalaryPayments;

use App\Filament\Resources\SalaryPayments\Pages\ManageSalaryPayments;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SalaryPaymentResource extends Resource
{
    protected static ?string $model = SalaryPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyBangladeshi;

    protected static string|UnitEnum|null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return RoleAccess::allows(RoleAccess::HR);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('employee_id')
                ->label('Employee')
                ->options(fn () => Employee::where('is_active', true)->pluck('name', 'id'))
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    if ($state && ($emp = Employee::find($state))) {
                        $set('base_salary', (float) $emp->monthly_salary);
                    }
                })
                ->required(),
            Select::make('month')
                ->options(collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => date('F', mktime(0, 0, 0, $m, 1))])->all())
                ->default((int) now()->format('n'))
                ->required(),
            TextInput::make('year')->numeric()->default((int) now()->format('Y'))->required(),
            TextInput::make('base_salary')->numeric()->prefix('৳')->required(),
            TextInput::make('bonus')->numeric()->prefix('৳')->default(0),
            TextInput::make('deduction')->numeric()->prefix('৳')->default(0),
            DatePicker::make('payment_date')->default(now())->required(),
            Select::make('account_id')->relationship('account', 'name')->preload()->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_date')->date()->sortable(),
                TextColumn::make('employee.name')->searchable(),
                TextColumn::make('month')->formatStateUsing(fn (int $state): string => date('M', mktime(0, 0, 0, $state, 1))),
                TextColumn::make('year'),
                TextColumn::make('net_paid')->money('BDT')->sortable(),
                TextColumn::make('account.name'),
            ])
            ->defaultSort('payment_date', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSalaryPayments::route('/')];
    }
}
