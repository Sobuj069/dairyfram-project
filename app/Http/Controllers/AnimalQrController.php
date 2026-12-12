<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Animals\AnimalResource;
use App\Models\Animal;
use App\Models\Shed;
use App\Models\User;
use App\Services\QrCodeService;
use App\Support\FarmContext;
use App\Support\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnimalQrController extends Controller
{
    public function scan(string $tagNo): RedirectResponse
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        $animal = Animal::query()->where('tag_no', $tagNo)->first();

        if (! $animal) {
            $unscoped = Animal::withoutGlobalScope('farm')->where('tag_no', $tagNo)->firstOrFail();
            $user = auth()->user();

            if ($user instanceof User && ! $user->isAdmin()) {
                $assigned = $user->farms()->pluck('farms.id');
                if ($assigned->isNotEmpty() && ! $assigned->contains($unscoped->farm_id)) {
                    abort(403);
                }
            }

            if ($unscoped->farm_id) {
                FarmContext::setActiveFarmId((int) $unscoped->farm_id);
            }

            $animal = $unscoped;
        }

        return redirect(AnimalResource::getUrl('view', ['record' => $animal]));
    }

    public function card(Animal $animal, QrCodeService $qrCode): View
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        $animal->loadMissing(['animalType', 'breed', 'shed', 'farm']);

        return view('qr.animal-card', [
            'animal' => $animal,
            'qrUri' => $qrCode->animalQrDataUri($animal),
            'scanUrl' => $qrCode->animalScanUrl($animal),
        ]);
    }

    public function sheet(Request $request, QrCodeService $qrCode): View
    {
        abort_unless(RoleAccess::allows(RoleAccess::LIVESTOCK), 403);

        $shedId = $request->integer('shed_id');

        $animals = Animal::query()
            ->with(['animalType', 'breed', 'shed', 'farm'])
            ->living()
            ->when($shedId > 0, fn ($q) => $q->where('shed_id', $shedId))
            ->orderBy('tag_no')
            ->get()
            ->map(fn (Animal $animal): array => [
                'animal' => $animal,
                'qrUri' => $qrCode->animalQrDataUri($animal),
                'scanUrl' => $qrCode->animalScanUrl($animal),
            ]);

        return view('qr.animal-sheet', [
            'items' => $animals,
            'sheds' => Shed::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedShedId' => $shedId,
        ]);
    }
}
