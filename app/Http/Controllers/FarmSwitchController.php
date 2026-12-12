<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\User;
use App\Support\FarmContext;
use Illuminate\Http\RedirectResponse;

class FarmSwitchController extends Controller
{
    public function __invoke(?string $farmId = null): RedirectResponse
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        if ($farmId === null || $farmId === 'all' || $farmId === '0') {
            FarmContext::setActiveFarmId(null);

            return back();
        }

        $farm = Farm::query()->where('is_active', true)->findOrFail((int) $farmId);

        if (! $user->isAdmin()) {
            $assigned = $user->farms()->pluck('farms.id');
            if ($assigned->isNotEmpty() && ! $assigned->contains($farm->id)) {
                abort(403);
            }
        }

        FarmContext::setActiveFarmId($farm->id);

        return back();
    }
}
