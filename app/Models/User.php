<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * An admin account. is_admin = Marketing Sunflower (every restaurant, card batches, card check,
 * users). Everyone else only sees the restaurants they belong to, with a role per restaurant:
 *   owner    reports, messages, waiters + cards, and the page / branches / survey
 *   manager  reports, messages, waiters + cards
 */
#[Hidden(['password', 'remember_token', 'login_token_hash', 'auth_epoch'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $guarded = [];

    public const ROLES = ['owner' => 'Dueño', 'manager' => 'Gerente', 'editor' => 'Editor (menú y eventos)'];

    /** What each role may do in its restaurants. */
    public const ABILITIES = [
        'owner' => ['manage', 'content', 'edit'],
        'manager' => ['manage'],
        'editor' => ['edit'],                // menu and events only
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'active' => 'boolean',
            'login_token_at' => 'datetime',
            'login_token_expires_at' => 'datetime',
            'password_set_at' => 'datetime',
            'auth_epoch' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class)->withPivot('role')->withTimestamps();
    }

    /** 'admin', 'owner', 'manager', 'editor' or null (no access). */
    public function roleFor(Restaurant $restaurant): ?string
    {
        if ($this->is_admin) {
            return 'admin';
        }

        return $this->restaurants()->whereKey($restaurant->id)->first()?->pivot->role;
    }

    /** May this user do $ability ('manage', 'content', 'edit' or 'admin') in $restaurant (or globally)? */
    public function allows(string $ability, ?Restaurant $restaurant = null): bool
    {
        if (! $this->active) {
            return false;
        }
        if ($this->is_admin) {
            return true;
        }
        if ($ability === 'admin' || ! $restaurant) {
            return false;
        }

        return in_array($ability, self::ABILITIES[$this->roleFor($restaurant)] ?? [], true);
    }

    /** @return Collection<int, Restaurant> */
    public function accessibleRestaurants(): Collection
    {
        if (! $this->active) {
            return collect();
        }

        return $this->is_admin
            ? Restaurant::orderBy('name')->get()
            : $this->restaurants()->orderBy('name')->get();
    }

    /** How long a "create your password" link works: an invitation from Usuarios, or a reset. */
    public const INVITE_HOURS = 24 * 7;
    public const RESET_MINUTES = 60;

    /**
     * New one-time link to create (or reset) the password; the previous link stops working.
     * Only the SHA-256 of the token is stored. Opening it shows a form; nothing happens until the
     * password is saved, so mail scanners that open links can't use it up or sign anyone in.
     */
    public function issuePasswordLink(bool $reset = false): string
    {
        $token = Str::random(48);
        $this->forceFill([
            'login_token_hash' => hash('sha256', $token),
            'login_token_at' => now(),
            'login_token_expires_at' => $reset ? now()->addMinutes(self::RESET_MINUTES) : now()->addHours(self::INVITE_HOURS),
        ])->save();

        return \App\Support\AppUrl::route('login.link', $token);   // mailed: APP_URL, not the request's Host
    }

    /** An invitation link (kept under its old name: Usuarios and the tests use it). */
    public function issueLoginLink(): string
    {
        return $this->issuePasswordLink();
    }

    public static function findByLoginToken(string $token): ?self
    {
        return static::where('login_token_hash', hash('sha256', $token))->where('active', true)
            ->where('login_token_expires_at', '>', now())->first();
    }

    /** Ends every session and trusted device of this user (they sign in again). */
    public function revokeSessions(): void
    {
        $this->forceFill(['auth_epoch' => (int) $this->auth_epoch + 1])->save();
    }

    public function hasPassword(): bool
    {
        return is_string($this->password) && $this->password !== '';
    }
}
