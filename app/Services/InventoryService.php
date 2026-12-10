<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;

class InventoryService
{
    public function removeMovementsFor(Model $reference): void
    {
        $movements = StockMovement::query()
            ->where('reference_type', $reference::class)
            ->where('reference_id', $reference->getKey())
            ->get();

        $itemIds = $movements->pluck('item_id')->unique();

        StockMovement::query()
            ->where('reference_type', $reference::class)
            ->where('reference_id', $reference->getKey())
            ->delete();

        foreach ($itemIds as $itemId) {
            $item = Item::find($itemId);
            if ($item) {
                $this->recalculateItem($item);
            }
        }
    }

    public function recordMovement(
        Item $item,
        string $direction,
        float $qty,
        float $unitCost,
        string $date,
        ?Model $reference = null,
        ?string $notes = null
    ): ?StockMovement {
        if ($qty <= 0) {
            return null;
        }

        $movement = StockMovement::create([
            'item_id' => $item->id,
            'date' => $date,
            'direction' => $direction,
            'qty' => round($qty, 3),
            'unit_cost' => round($unitCost, 4),
            'total_cost' => round($qty * $unitCost, 2),
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'notes' => $notes,
        ]);

        $this->recalculateItem($item);

        return $movement;
    }

    public function recalculateItem(Item $item): void
    {
        $movements = StockMovement::query()
            ->where('item_id', $item->id)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $stock = 0.0;
        $avgCost = (float) $item->avg_cost;
        $hasInMovement = false;

        foreach ($movements as $m) {
            $qty = (float) $m->qty;
            if ($m->direction === StockMovement::DIRECTION_IN) {
                $hasInMovement = true;
                $currentValue = max(0.0, $stock) * $avgCost;
                $inValue = $qty * (float) $m->unit_cost;
                $newStock = $stock + $qty;
                $avgCost = $newStock > 0 ? ($currentValue + $inValue) / $newStock : (float) $m->unit_cost;
                $stock = $newStock;
            } else {
                $stock -= $qty;
            }
        }

        $item->update([
            'current_stock' => round($stock, 3),
            'avg_cost' => $hasInMovement ? round($avgCost, 4) : $item->avg_cost,
        ]);
    }
}
