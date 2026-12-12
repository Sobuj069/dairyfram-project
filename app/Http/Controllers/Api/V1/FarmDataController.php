<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Batch;
use App\Models\Farm;
use App\Models\Item;
use App\Models\MilkRecord;
use App\Models\Shed;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FarmReminderService;
use App\Services\QrCodeService;
use App\Support\FarmContext;
use App\Support\RoleAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmDataController extends Controller
{
    public function farms(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Farm::query()->where('is_active', true)->orderBy('name');
        if (! $user->isAdmin()) {
            $assigned = $user->farms()->pluck('farms.id');
            if ($assigned->isNotEmpty()) {
                $query->whereIn('id', $assigned);
            }
        }

        return response()->json([
            'data' => $query->get(),
            'active_farm_id' => FarmContext::selectedFarmId(),
        ]);
    }

    public function dashboard(): JsonResponse
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $livingAnimals = Animal::query()->living()->count();
        $runningBirds = (int) Batch::query()->where('status', Batch::STATUS_RUNNING)->sum('current_qty');
        $todayMilk = round((float) MilkRecord::query()->whereDate('date', $today)->sum('total_qty'), 2);
        $monthlyIn = round((float) Transaction::query()->where('type', Transaction::TYPE_IN)->whereDate('date', '>=', $monthStart)->sum('amount'), 2);
        $monthlyOut = round((float) Transaction::query()->where('type', Transaction::TYPE_OUT)->whereDate('date', '>=', $monthStart)->sum('amount'), 2);

        return response()->json([
            'data' => [
                'active_farm_id' => FarmContext::selectedFarmId(),
                'living_animals' => $livingAnimals,
                'running_birds' => $runningBirds,
                'today_milk_litres' => $todayMilk,
                'month_cash_in' => $monthlyIn,
                'month_cash_out' => $monthlyOut,
                'month_net_cashflow' => round($monthlyIn - $monthlyOut, 2),
                'alerts' => app(FarmReminderService::class)->collectSummary(),
            ],
        ]);
    }

    public function animals(Request $request): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        $search = trim((string) $request->query('search', ''));
        $shedId = $request->integer('shed_id');
        $status = $request->query('status');
        $perPage = min(100, max(1, $request->integer('per_page', 25)));

        $animals = Animal::query()
            ->with(['animalType:id,name', 'breed:id,name', 'shed:id,name', 'farm:id,name,code'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('tag_no', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->when($shedId > 0, fn ($q) => $q->where('shed_id', $shedId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('tag_no')
            ->paginate($perPage);

        return response()->json($animals);
    }

    public function showAnimal(Animal $animal, QrCodeService $qrCode): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        $animal->loadMissing(['animalType', 'breed', 'shed', 'farm']);

        return response()->json([
            'data' => [
                'id' => $animal->id,
                'farm_id' => $animal->farm_id,
                'farm' => $animal->farm?->only(['id', 'name', 'code']),
                'tag_no' => $animal->tag_no,
                'name' => $animal->name,
                'type' => $animal->animalType?->name,
                'breed' => $animal->breed?->name,
                'shed' => $animal->shed?->name,
                'gender' => $animal->gender,
                'category' => $animal->category,
                'status' => $animal->status,
                'latest_weight_kg' => $animal->latestWeightKg(),
                'total_cost' => $animal->totalCost(),
                'milk_income' => $animal->milkIncome(),
                'sale_income' => $animal->saleIncome(),
                'net_profit' => $animal->netProfit(),
                'qr_scan_url' => $qrCode->animalScanUrl($animal),
            ],
        ]);
    }

    public function findByTag(string $tagNo, QrCodeService $qrCode): JsonResponse
    {
        $animal = Animal::query()->where('tag_no', $tagNo)->firstOrFail();

        return $this->showAnimal($animal, $qrCode);
    }

    public function sheds(): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        return response()->json([
            'data' => Shed::query()
                ->with('farm:id,name,code')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'farm_id', 'name', 'code', 'capacity']),
        ]);
    }

    public function batches(): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        return response()->json([
            'data' => Batch::query()
                ->with(['animalType:id,name', 'shed:id,name'])
                ->where('status', Batch::STATUS_RUNNING)
                ->orderBy('batch_no')
                ->get(['id', 'farm_id', 'batch_no', 'name', 'animal_type_id', 'shed_id', 'current_qty']),
        ]);
    }

    public function feedItems(): JsonResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::INVENTORY_FEED), 403);

        return response()->json([
            'data' => Item::query()
                ->with('unit:id,name,short_name')
                ->where('type', Item::TYPE_FEED)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'farm_id', 'name', 'unit_id', 'current_stock', 'avg_cost']),
        ]);
    }
}
