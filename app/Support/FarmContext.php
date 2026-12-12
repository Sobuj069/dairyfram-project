<?php

namespace App\Support;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FarmContext
{
    public const SESSION_KEY = 'active_farm_id';

    private static ?int $forcedFarmId = null;

    /**
     * Force a specific farm context for the current execution (API/tests/CLI).
     */
    public static function forceFarmId(?int $farmId): void
    {
        self::$forcedFarmId = $farmId;
    }

    public static function clearForced(): void
    {
        self::$forcedFarmId = null;
    }

    public static function setActiveFarmId(?int $farmId): void
    {
        if (! app()->bound('session')) {
            self::forceFarmId($farmId);

            return;
        }

        if ($farmId === null || $farmId <= 0) {
            session()->forget(self::SESSION_KEY);
        } else {
            session([self::SESSION_KEY => $farmId]);
        }
    }

    /**
     * Return the explicitly selected farm ID from API/session, or null for "All Farms".
     */
    public static function selectedFarmId(): ?int
    {
        if (self::$forcedFarmId !== null && self::$forcedFarmId > 0) {
            return self::$forcedFarmId;
        }

        $request = app()->bound('request') ? request() : null;
        if ($request && $request->is('api/*')) {
            $headerFarm = $request->header('X-Farm-Id') ?? $request->query('farm_id');
            if (is_numeric($headerFarm) && (int) $headerFarm > 0) {
                return (int) $headerFarm;
            }
        }

        if (app()->bound('session') && session()->has(self::SESSION_KEY)) {
            $value = session(self::SESSION_KEY);

            return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
        }

        return null;
    }

    /**
     * Return the list of farm IDs the current query scope should filter to, or null for all.
     *
     * @return list<int>|null
     */
    public static function visibleFarmIds(): ?array
    {
        if (! Schema::hasTable('farms')) {
            return null;
        }

        $selected = self::selectedFarmId();
        $user = auth()->check() ? auth()->user() : null;

        if ($user instanceof User && ! $user->isAdmin() && Schema::hasTable('farm_user')) {
            $assignedIds = DB::table('farm_user')
                ->where('user_id', $user->id)
                ->pluck('farm_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();

            if ($assignedIds !== []) {
                if ($selected !== null && in_array($selected, $assignedIds, true)) {
                    return [$selected];
                }

                return $assignedIds;
            }
        }

        return $selected !== null ? [$selected] : null;
    }

    /**
     * Determine which farm_id newly created records should automatically receive.
     */
    public static function currentIdForCreate(): ?int
    {
        if (! Schema::hasTable('farms')) {
            return null;
        }

        $visible = self::visibleFarmIds();
        if ($visible !== null && $visible !== []) {
            return $visible[0];
        }

        return Farm::defaultId();
    }

    /**
     * Return active Farm model if a single farm context is selected or defaulted.
     */
    public static function activeFarm(): ?Farm
    {
        if (! Schema::hasTable('farms')) {
            return null;
        }

        $id = self::selectedFarmId();
        if ($id !== null) {
            return Farm::find($id);
        }

        $visible = self::visibleFarmIds();
        if ($visible !== null && count($visible) === 1) {
            return Farm::find($visible[0]);
        }

        return Farm::ensureDefault();
    }
}
