<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'team'];

    protected $hidden = ['password', 'remember_token', 'login_token_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'login_token_expires_at' => 'datetime',
        ];
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Route van een verslaggever (teamatlas). */
    public function teamRoute(): BelongsTo
    {
        return $this->belongsTo(TeamRoute::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'reporter_id');
    }

    /**
     * Maak een nieuwe persoonlijke inloglink voor een verslaggever.
     * Alleen de hash wordt opgeslagen; de link zelf wordt één keer getoond.
     */
    public function issueLoginToken(int $validDays = 30): string
    {
        $token = Str::random(48);

        $this->forceFill([
            'login_token_hash' => hash('sha256', $token),
            'login_token_expires_at' => now()->addDays($validDays),
        ])->save();

        return $token;
    }

    public static function findByLoginToken(string $token): ?self
    {
        return static::query()
            ->where('login_token_hash', hash('sha256', $token))
            ->where('login_token_expires_at', '>', now())
            ->first();
    }
}
