<?php

namespace App\Models;

use App\Models\Concerns\LogsFarmActivity;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsFarmActivity, Notifiable;

    /**
     * @var list<string>
     */
    protected array $activityLogExcept = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function farms(): BelongsToMany
    {
        return $this->belongsToMany(Farm::class)->withTimestamps();
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * Issue a personal API Bearer token ("{id}|{plain}") stored as SHA-256.
     *
     * @param  list<string>|null  $abilities
     * @return array{plainTextToken: string, token: ApiToken}
     */
    public function createApiToken(string $name, ?array $abilities = null, ?Carbon $expiresAt = null): array
    {
        $plain = Str::random(40);
        $token = $this->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plain),
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        return [
            'plainTextToken' => "{$token->id}|{$plain}",
            'token' => $token,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }
}
