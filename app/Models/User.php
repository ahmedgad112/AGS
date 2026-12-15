<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\RoleName;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $issued_password
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_active
 * @property string|null $locale
 * @property string|null $theme
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'issued_password'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'issued_password' => 'encrypted',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // A password changed any other way is theirs: the copy we made no longer opens the account.
        static::updating(function (User $user): void {
            if ($user->isDirty('password') && ! $user->isDirty('issued_password')) {
                $user->setAttribute('issued_password', null);
            }
        });
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function isStaff(): bool
    {
        return $this->can(Permission::AdminAccess->value);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin->value);
    }

    /**
     * Whether this account holds everything the other one does, and may therefore manage it.
     */
    public function covers(User $other): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return ! $other->isSuperAdmin()
            && $this->holdsAll($other->getAllPermissions()->pluck('name')->all());
    }

    /** Only a Super Admin signs in as others, and never as a peer, a disabled account or themselves. */
    public function canImpersonate(User $other): bool
    {
        return $this->isSuperAdmin() && $other->id !== $this->id && $other->is_active && ! $other->isSuperAdmin();
    }

    /** @param  array<int, string>  $permissions */
    public function holdsAll(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->can($permission)) {
                return false;
            }
        }

        return true;
    }

    public function isLastActiveSuperAdmin(): bool
    {
        return $this->is_active
            && $this->isSuperAdmin()
            && User::role(RoleName::SuperAdmin->value)->where('is_active', true)->count() === 1;
    }
}
