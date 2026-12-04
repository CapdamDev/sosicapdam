<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'last_name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Anyone with an account may use the public panel ("Mis tickets").
     * The staff panel requires at least one role.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'public' || $this->roles()->exists();
    }

    /** True for people who only registered to follow their tickets. */
    public function isPortalOnly(): bool
    {
        return ! $this->roles()->exists();
    }

    public static function normalizeUsername(?string $username): ?string
    {
        return $username === null ? null : strtolower(trim($username));
    }

    /** Usernames are stored lowercase; MySQL compares case-insensitively anyway. */
    protected function setUsernameAttribute(?string $value): void
    {
        $this->attributes['username'] = self::normalizeUsername($value);
    }

    /** An empty email field is stored as NULL so the unique index allows many users without one. */
    protected function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = filled($value) ? trim($value) : null;
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->name} {$this->last_name}");
    }

    /** @return HasMany<Ticket, $this> */
    public function reportedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_user_id');
    }
}
