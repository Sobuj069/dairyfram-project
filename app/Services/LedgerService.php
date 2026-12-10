<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;

class LedgerService
{
    public function removeTransactionsFor(Model $reference): void
    {
        Transaction::query()
            ->where('reference_type', $reference::class)
            ->where('reference_id', $reference->getKey())
            ->delete();
    }

    public function syncTransaction(
        Model $reference,
        ?int $accountId,
        string $type,
        float $amount,
        string $date,
        string $category,
        string $description
    ): void {
        $this->removeTransactionsFor($reference);

        $amount = round($amount, 2);
        if ($amount <= 0 || $accountId === null) {
            return;
        }

        Transaction::create([
            'account_id' => $accountId,
            'date' => $date,
            'type' => $type,
            'amount' => $amount,
            'category' => $category,
            'description' => $description,
            'reference_type' => $reference::class,
            'reference_id' => $reference->getKey(),
            'user_id' => auth()->id(),
        ]);
    }
}
