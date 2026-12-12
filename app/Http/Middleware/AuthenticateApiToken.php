<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (blank($bearer) || ! str_contains($bearer, '|')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        [$id, $plainText] = explode('|', $bearer, 2);
        if (! is_numeric($id) || blank($plainText)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = ApiToken::query()->with('user')->find((int) $id);
        if (
            ! $token
            || $token->isExpired()
            || ! hash_equals($token->token, hash('sha256', $plainText))
            || ! $token->user
            || ! $token->user->is_active
        ) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::setUser($token->user);
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);

        $token->forceFill(['last_used_at' => now()])->saveQuietly();

        return $next($request);
    }
}
