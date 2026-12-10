<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Batch;
use App\Models\CostEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CostAllocationService
{
    public function clearForSource(Model $source): void
    {
        CostEntry::query()
            ->where('source_type', $source::class)
            ->where('source_id', $source->getKey())
            ->delete();
    }

    public function recordDirect(
        Model $costable,
        string $costType,
        float $amount,
        string $date,
        ?Model $source = null,
        ?string $description = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        CostEntry::create([
            'costable_type' => $costable::class,
            'costable_id' => $costable->getKey(),
            'cost_type' => $costType,
            'amount' => round($amount, 2),
            'date' => $date,
            'description' => $description,
            'source_type' => $source ? $source::class : null,
            'source_id' => $source?->getKey(),
        ]);
    }

    public function allocateToShed(
        int $shedId,
        string $costType,
        float $amount,
        string $date,
        ?Model $source = null,
        ?string $description = null
    ): void {
        $targets = $this->collectWeightedTargets(shedId: $shedId);
        $this->distribute($targets, $costType, $amount, $date, $source, $description);
    }

    public function allocateToAnimalType(
        int $animalTypeId,
        string $costType,
        float $amount,
        string $date,
        ?Model $source = null,
        ?string $description = null
    ): void {
        $targets = $this->collectWeightedTargets(animalTypeId: $animalTypeId);
        $this->distribute($targets, $costType, $amount, $date, $source, $description);
    }

    public function allocateFarmOverhead(
        string $costType,
        float $amount,
        string $date,
        ?Model $source = null,
        ?string $description = null
    ): void {
        $targets = $this->collectWeightedTargets();
        $this->distribute($targets, $costType, $amount, $date, $source, $description);
    }

    /**
     * @return Collection<int, array{model: Model, weight: int}>
     */
    private function collectWeightedTargets(?int $shedId = null, ?int $animalTypeId = null): Collection
    {
        $animalsQuery = Animal::query()->living();
        $batchesQuery = Batch::query()->where('status', Batch::STATUS_RUNNING);

        if ($shedId !== null) {
            $animalsQuery->where('shed_id', $shedId);
            $batchesQuery->where('shed_id', $shedId);
        }

        if ($animalTypeId !== null) {
            $animalsQuery->where('animal_type_id', $animalTypeId);
            $batchesQuery->where('animal_type_id', $animalTypeId);
        }

        $targets = collect();

        foreach ($animalsQuery->get() as $animal) {
            $targets->push(['model' => $animal, 'weight' => 1]);
        }

        foreach ($batchesQuery->get() as $batch) {
            $targets->push(['model' => $batch, 'weight' => max(1, (int) $batch->current_qty)]);
        }

        return $targets;
    }

    /**
     * @param  Collection<int, array{model: Model, weight: int}>  $targets
     */
    private function distribute(
        Collection $targets,
        string $costType,
        float $amount,
        string $date,
        ?Model $source = null,
        ?string $description = null
    ): void {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }

        if ($targets->isEmpty()) {
            CostEntry::create([
                'costable_type' => null,
                'costable_id' => null,
                'cost_type' => $costType,
                'amount' => $amount,
                'date' => $date,
                'description' => $description,
                'source_type' => $source ? $source::class : null,
                'source_id' => $source?->getKey(),
            ]);

            return;
        }

        $totalWeight = (int) $targets->sum('weight');
        $remaining = $amount;
        $lastIndex = $targets->count() - 1;

        foreach ($targets->values() as $index => $entry) {
            if ($index === $lastIndex) {
                $share = round($remaining, 2);
            } else {
                $share = round(($amount * $entry['weight']) / max(1, $totalWeight), 2);
                $remaining = round($remaining - $share, 2);
            }

            if ($share <= 0) {
                continue;
            }

            $this->recordDirect(
                $entry['model'],
                $costType,
                $share,
                $date,
                $source,
                $description
            );
        }
    }
}
