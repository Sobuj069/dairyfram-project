<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\QurbaniAnimal;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QurbaniService
{
    /**
     * Reserve a Qurbani animal for a buyer with optional booking advance.
     */
    public function book(
        QurbaniAnimal $entry,
        int $customerId,
        float $agreedPrice,
        float $advanceAmount = 0.0,
        ?int $accountId = null,
        ?string $bookingDate = null,
        ?string $notes = null
    ): QurbaniAnimal {
        if ($entry->status === QurbaniAnimal::STATUS_SOLD) {
            throw new InvalidArgumentException('This animal has already been sold for Qurbani.');
        }

        $entry->update([
            'customer_id' => $customerId,
            'agreed_price' => max(0.0, round($agreedPrice, 2)),
            'advance_amount' => max(0.0, round($advanceAmount, 2)),
            'account_id' => $accountId,
            'booking_date' => $bookingDate ?: now()->toDateString(),
            'status' => QurbaniAnimal::STATUS_BOOKED,
            'notes' => $notes ?? $entry->notes,
        ]);

        return $entry->fresh(['animal', 'customer', 'account']);
    }

    /**
     * Finalize delivery and create the official animal Sale invoice without double-counting the advance.
     */
    public function deliverAndInvoice(
        QurbaniAnimal $entry,
        float $finalPayment = 0.0,
        ?int $accountId = null,
        ?string $deliveryDate = null
    ): Sale {
        return DB::transaction(function () use ($entry, $finalPayment, $accountId, $deliveryDate): Sale {
            if ($entry->status === QurbaniAnimal::STATUS_SOLD && $entry->sale_id !== null) {
                throw new InvalidArgumentException('This Qurbani animal already has a finalized sale invoice.');
            }

            $entry->loadMissing(['animal', 'customer']);

            // Remove temporary booking ledger transaction so the Sale owns the full receipt.
            app(LedgerService::class)->removeTransactionsFor($entry);

            $saleDate = $deliveryDate ?: now()->toDateString();
            $finalPrice = round((float) ($entry->agreed_price > 0 ? $entry->agreed_price : $entry->asking_price), 2);
            $totalPaid = min($finalPrice, round((float) $entry->advance_amount + max(0.0, $finalPayment), 2));
            $paymentAccountId = $accountId ?? $entry->account_id;

            $sale = Sale::create([
                'farm_id' => $entry->farm_id,
                'customer_id' => $entry->customer_id,
                'sale_date' => $saleDate,
                'sale_category' => 'animal',
                'discount' => 0,
                'paid_amount' => $paymentAccountId !== null ? $totalPaid : 0.0,
                'account_id' => $paymentAccountId,
                'notes' => "Qurbani {$entry->season_year} ({$entry->animal?->tag_no})",
            ]);

            $sale->items()->create([
                'item_type' => 'animal',
                'sellable_type' => Animal::class,
                'sellable_id' => $entry->animal_id,
                'description' => ($entry->animal?->display_name ?? "Animal #{$entry->animal_id}")." - {$entry->season_label}",
                'qty' => 1,
                'unit' => 'animal',
                'unit_price' => $finalPrice,
                'total_price' => $finalPrice,
            ]);

            $sale->syncEffects();

            $entry->updateQuietly([
                'agreed_price' => $finalPrice,
                'account_id' => $paymentAccountId,
                'delivery_date' => $saleDate,
                'sale_id' => $sale->id,
                'status' => QurbaniAnimal::STATUS_SOLD,
            ]);

            return $sale->fresh(['customer', 'items']);
        });
    }

    /**
     * Cancel an active Qurbani booking and reverse any booking advance transaction.
     */
    public function cancelBooking(QurbaniAnimal $entry): QurbaniAnimal
    {
        if ($entry->status === QurbaniAnimal::STATUS_SOLD) {
            throw new InvalidArgumentException('Delivered Qurbani sales must be reversed by deleting the Sale invoice.');
        }

        $entry->update([
            'customer_id' => null,
            'account_id' => null,
            'agreed_price' => 0,
            'advance_amount' => 0,
            'booking_date' => null,
            'status' => QurbaniAnimal::STATUS_AVAILABLE,
        ]);

        return $entry->fresh(['animal']);
    }
}
