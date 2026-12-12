<?php

namespace App\Filament\Pages;

use App\Models\Animal;
use App\Models\Batch;
use App\Models\FarmSetting;
use App\Models\FeedConsumption;
use App\Models\Item;
use App\Models\MilkRecord;
use App\Models\Shed;
use App\Models\Treatment;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class WorkerQuickEntry extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.worker-quick-entry';

    public string $tab = 'milk';

    public string $date = '';

    /** @var array<int, array{animal_id: int, tag_no: string, name: string, status: string, withdrawal: bool, morning_qty: float|string, evening_qty: float|string}> */
    public array $milkRows = [];

    public string $feedTargetType = 'shed';

    public ?int $feedTargetId = null;

    public ?int $feedItemId = null;

    public float|string $feedQty = '';

    public string $feedNotes = '';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Breeding & Production');
    }

    public static function getNavigationLabel(): string
    {
        return __('Mobile Worker PWA');
    }

    public function getTitle(): string
    {
        return __('Mobile Worker Quick Entry');
    }

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::LIVESTOCK);
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->loadMilkRows();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['milk', 'feed'], true)) {
            $this->tab = $tab;
        }
    }

    public function updatedDate(): void
    {
        $this->loadMilkRows();
    }

    public function updatedFeedTargetType(): void
    {
        $this->feedTargetId = null;
    }

    public function loadMilkRows(): void
    {
        $animals = Animal::query()
            ->living()
            ->where('gender', 'female')
            ->whereHas('animalType', fn ($q) => $q->where('produces_milk', true))
            ->orderByRaw("CASE WHEN status = 'lactating' THEN 0 ELSE 1 END")
            ->orderBy('tag_no')
            ->get();

        $existing = MilkRecord::query()
            ->whereDate('date', $this->date)
            ->get()
            ->keyBy('animal_id');

        $withdrawals = Treatment::query()
            ->where('target_type', Animal::class)
            ->whereNotNull('withdrawal_until')
            ->whereDate('withdrawal_until', '>=', $this->date)
            ->pluck('target_id')
            ->flip();

        $this->milkRows = $animals->map(function (Animal $animal) use ($existing, $withdrawals): array {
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

    public function saveMilk(): void
    {
        $rate = (float) FarmSetting::current()->default_milk_price;
        $saved = 0;

        foreach ($this->milkRows as $row) {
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
                    'estimated_rate' => $rate,
                ]
            );
            $saved++;
        }

        Notification::make()
            ->title(__('Saved :count milk record(s) for :date', ['count' => $saved, 'date' => $this->date]))
            ->success()
            ->send();

        $this->loadMilkRows();
    }

    public function saveFeed(): void
    {
        $qty = (float) $this->feedQty;
        if (! $this->feedItemId || ! $this->feedTargetId || $qty <= 0) {
            Notification::make()->title(__('Select feed item, target, and valid quantity'))->warning()->send();

            return;
        }

        $targetClass = match ($this->feedTargetType) {
            'animal' => Animal::class,
            'batch' => Batch::class,
            default => Shed::class,
        };

        FeedConsumption::create([
            'date' => $this->date,
            'item_id' => $this->feedItemId,
            'qty' => $qty,
            'target_type' => $targetClass,
            'target_id' => $this->feedTargetId,
            'notes' => $this->feedNotes ?: null,
        ]);

        $this->feedQty = '';
        $this->feedNotes = '';

        Notification::make()->title(__('Feed consumption recorded'))->success()->send();
    }

    /**
     * @return Collection<int, array{id: int, label: string}>
     */
    public function getFeedTargets(): Collection
    {
        return match ($this->feedTargetType) {
            'animal' => Animal::query()->living()->orderBy('tag_no')->get()
                ->map(fn (Animal $a): array => ['id' => $a->id, 'label' => $a->display_name]),
            'batch' => Batch::query()->where('status', Batch::STATUS_RUNNING)->orderBy('batch_no')->get()
                ->map(fn (Batch $b): array => ['id' => $b->id, 'label' => $b->display_name]),
            default => Shed::query()->where('is_active', true)->orderBy('name')->get()
                ->map(fn (Shed $s): array => ['id' => $s->id, 'label' => $s->name]),
        };
    }

    /**
     * @return Collection<int, Item>
     */
    public function getFeedItems(): Collection
    {
        return Item::query()
            ->with('unit')
            ->where('type', Item::TYPE_FEED)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
