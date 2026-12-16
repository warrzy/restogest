<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Notifications\ResetPasswordNotification;
use App\Domain\Identity\Notifications\VerifyEmailNotification;
use App\Support\Database\HasPublicUlid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $email
 * @property string|null $phone
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $avatar_path
 * @property bool $is_platform_admin
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $last_login_at
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $sessions_revoked_at
 * @property string|null $deactivation_reason
 * @property string|null $remember_token
 * @property int|null $current_organization_id
 * @property int|null $current_establishment_id
 * @property-read Collection<int, Membership> $memberships
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUlid, Notifiable;

    /** @var list<string> */
    protected $fillable = ['first_name', 'last_name', 'name', 'email', 'phone', 'password'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'sessions_revoked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Le nom complet est dérivé du prénom et du nom.
        static::saving(function (User $user): void {
            $full = trim(($user->first_name ?? '').' '.($user->last_name ?? ''));
            if ($full !== '') {
                $user->name = $full;
            }
        });
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isActivePlatformAdmin(): bool
    {
        return $this->is_platform_admin && $this->deactivated_at === null;
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    public function initials(): string
    {
        $parts = array_filter([$this->first_name, $this->last_name]);
        if ($parts === []) {
            $parts = explode(' ', $this->name);
        }

        return mb_strtoupper(implode('', array_map(fn (string $p): string => mb_substr($p, 0, 1), array_slice($parts, 0, 2))));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /** @param string $token */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
