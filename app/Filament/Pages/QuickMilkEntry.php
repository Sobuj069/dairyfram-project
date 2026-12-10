<?php

namespace App\Filament\Pages;

use App\Models\Animal;
use App\Models\FarmSetting;
use App\Models\MilkRecord;
use App\Models\Treatment;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class QuickMilkEntry extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.quick-milk-entry';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Quick Bulk Milk Entry');
    }

    public function getTitle(): string
    {
        return __('Quick Daily Milk Entry');
    }

    public string $date = '';

    /** @var array<int, array{animal_id: int, tag_no: string, name: string, status: string, withdrawal: bool, morning_qty: float|string, evening_qty: float|string}> */
    public array $rows = [];

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION);
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->loadRows();
    }

    public function updatedDate(): void
    {
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $animals = Animal::query()
            ->living()
            ->where('gender', 'female')
            ->whereHas('animalType', fn ($q) => $q->where('produces_milk', true))
            ->orderByRaw("CASE WHEN status = 'lactating' THEN 0 ELSE 1 END")
            ->orderBy('tag_no')
            ->get();

        $existing = MilkRecord::query()
            ->where('date', $this->date)
            ->get()
            ->keyBy('animal_id');

        $withdrawals = Treatment::query()
            ->where('target_type', Animal::class)
            ->whereNotNull('withdrawal_until')
            ->where('withdrawal_until', '>=', $this->date)
            ->pluck('target_id')
            ->flip();

        $this->rows = $animals->map(function (Animal $animal) use ($existing, $withdrawals): array {
            $rec = $existing->get($animal->id);

            return [
                'animal_id' => $animal->id,
                'tag_no' => $animal->tag_no,
                'name' => $animal->name ?? '-',
                'status' => $animal->status,
                'withdrawal' => $withdrawals->has($animal->id),
                'morning_qty' => $rec ? (float) $rec->morning_qty : 0,
                'evening_qty' => $rec ? (float) $rec->evening_qty : 0,
            ];
        })->values()->all();
    }

    public function save(): void
    {
        $rate = (float) FarmSetting::current()->default_milk_price;
        $saved = 0;

        foreach ($this->rows as $row) {
            $morning = max(0.0, (float) ($row['morning_qty'] ?? 0));
            $evening = max(0.0, (float) ($row['evening_qty'] ?? 0));

            if ($morning <= 0 && $evening <= 0) {
                continue;
            }

            MilkRecord::updateOrCreate(
                ['animal_id' => $row['animal_id'], 'date' => $this->date],
                [
                    'morning_qty' => $morning,
                    'evening_qty' => $evening,
                    'total_qty' => round($morning + $evening, 2),
                    'estimated_rate' => $rate,
                ]
            );
            $saved++;
        }

        Notification::make()
            ->title(__('Saved :count milk record(s) for :date', ['count' => $saved, 'date' => $this->date]))
            ->success()
            ->send();

        $this->loadRows();
    }
}
