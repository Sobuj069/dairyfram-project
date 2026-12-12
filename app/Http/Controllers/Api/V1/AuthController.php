<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Farm;
use App\Models\User;
use App\Support\FarmContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Your account is inactive.'], 403);
        }

        $issued = $user->createApiToken($credentials['device_name'] ?? 'mobile-app');

        return response()->json([
            'token' => $issued['plainTextToken'],
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->getRoleNames()->values(),
            ],
            'farms' => $this->accessibleFarms($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->getRoleNames()->values(),
            ],
            'active_farm_id' => FarmContext::selectedFarmId(),
            'farms' => $this->accessibleFarms($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');
        if ($token instanceof ApiToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function accessibleFarms(User $user): array
    {
        $query = Farm::query()->where('is_active', true)->orderBy('name');

        if (! $user->isAdmin()) {
            $assignedIds = $user->farms()->pluck('farms.id');
            if ($assignedIds->isNotEmpty()) {
                $query->whereIn('id', $assignedIds);
            }
        }

        return $query->get(['id', 'name', 'code', 'currency_symbol', 'default_milk_price', 'default_egg_price'])
            ->toArray();
    }
}
