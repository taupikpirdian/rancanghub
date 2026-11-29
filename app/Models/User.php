<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Roles that only a superadmin may give or manage; an admin works with the other roles only.
     *
     * @var array<int, string>
     */
    public const SUPERADMIN_ONLY_ROLES = ['superadmin', 'admin'];

    /**
     * Whether this account may assign the given role.
     */
    public function canAssignRole(string $role): bool
    {
        return $this->hasRole('superadmin') || ! in_array($role, self::SUPERADMIN_ONLY_ROLES, true);
    }

    /**
     * Whether this account may edit or switch the given account.
     */
    public function canManageAccount(User $account): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        return $this->hasRole('admin')
            && ($account->id === $this->id || ! $account->hasAnyRole(self::SUPERADMIN_ONLY_ROLES));
    }

    /**
     * Whether this account may delete the given user account.
     */
    public function canDeleteAccount(User $account): bool
    {
        return $this->canManageAccount($account)
            && $account->id !== $this->id
            && ! $account->hasRole('superadmin');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
