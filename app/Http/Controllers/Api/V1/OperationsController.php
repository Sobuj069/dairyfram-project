<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\FarmSetting;
use App\Models\FeedConsumption;
use App\Models\MilkDelivery;
use App\Models\MilkRecord;
use App\Models\QurbaniAnimal;
use App\Models\Shed;
use App\Services\QurbaniService;
use App\Support\RoleAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function storeMilkRecord(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::BREEDING_PRODUCTION), 403);

        $validated = $request->validate([
            'animal_id' => ['required', 'integer', 'exists:animals,id'],
            'date' => ['required', 'date'],
            'morning_qty' => ['required', 'numeric', 'min:0'],
            'evening_qty' => ['required', 'numeric', 'min:0'],
            'fat_percent' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'estimated_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $animal = Animal::findOrFail($validated['animal_id']);
        $rate = isset($validated['estimated_rate']) && (float) $validated['estimated_rate'] > 0
            ? (float) $validated['estimated_rate']
            : (float) ($animal->farm?->default_milk_price ?? FarmSetting::current()->default_milk_price);

        $record = MilkRecord::updateOrCreate(
            ['animal_id' => $animal->id, 'date' => $validated['date']],
            [
                'farm_id' => $animal->farm_id,
                'morning_qty' => (float) $validated['morning_qty'],
                'evening_qty' => (float) $validated['evening_qty'],
                'fat_percent' => $validated['fat_percent'] ?? null,
                'estimated_rate' => $rate,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return response()->json(['data' => $record->fresh()], 201);
    }

    public function storeFeedConsumption(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::INVENTORY_FEED), 403);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'target_type' => ['required', 'in:animal,batch,shed'],
            'target_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string'],
        ]);

        $targetClass = match ($validated['target_type']) {
            'animal' => Animal::class,
            'batch' => Batch::class,
            default => Shed::class,
        };

        $target = $targetClass::findOrFail((int) $validated['target_id']);

        $consumption = FeedConsumption::create([
            'farm_id' => $target->getAttribute('farm_id'),
            'date' => $validated['date'],
            'item_id' => (int) $validated['item_id'],
            'qty' => (float) $validated['qty'],
            'target_type' => $targetClass,
            'target_id' => $target->getKey(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['data' => $consumption->fresh()], 201);
    }

    public function milkDeliveries(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::FINANCE), 403);

        $date = $request->query('date', now()->toDateString());

        $deliveries = MilkDelivery::query()
            ->with('customer:id,name,phone')
            ->whereDate('date', (string) $date)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $deliveries]);
    }

    public function storeMilkDelivery(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::FINANCE), 403);

        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'date' => ['required', 'date'],
            'morning_qty' => ['required', 'numeric', 'min:0'],
            'evening_qty' => ['required', 'numeric', 'min:0'],
            'rate_per_litre' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        $delivery = MilkDelivery::updateOrCreate(
            ['customer_id' => $customer->id, 'date' => $validated['date']],
            [
                'farm_id' => $customer->farm_id,
                'morning_qty' => (float) $validated['morning_qty'],
                'evening_qty' => (float) $validated['evening_qty'],
                'rate_per_litre' => (float) ($validated['rate_per_litre'] ?? FarmSetting::current()->default_milk_price),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return response()->json(['data' => $delivery->fresh('customer:id,name,phone')], 201);
    }

    public function qurbaniAnimals(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::FINANCE), 403);

        $seasonYear = $request->integer('season_year');
        $status = $request->query('status');

        $rows = QurbaniAnimal::query()
            ->with(['animal:id,tag_no,name,category,breed_id', 'customer:id,name,phone'])
            ->when($seasonYear > 0, fn ($q) => $q->where('season_year', $seasonYear))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('season_year')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function bookQurbaniAnimal(Request $request, QurbaniAnimal $qurbaniAnimal, QurbaniService $qurbani): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::FINANCE), 403);

        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'agreed_price' => ['required', 'numeric', 'min:1'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'booking_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $updated = $qurbani->book(
            $qurbaniAnimal,
            (int) $validated['customer_id'],
            (float) $validated['agreed_price'],
            (float) ($validated['advance_amount'] ?? 0),
            isset($validated['account_id']) ? (int) $validated['account_id'] : null,
            $validated['booking_date'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json(['data' => $updated]);
    }
}
