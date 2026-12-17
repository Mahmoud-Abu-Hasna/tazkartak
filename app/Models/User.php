<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name', 'email', 'password',
    'is_buyer', 'is_seller', 'is_admin',
    'phone', 'locale', 'status', 'country_id', 'city_id',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Single source for the default (fallback) staff role name. */
    public const DEFAULT_STAFF_ROLE = 'staff';

    /** Role backing the Gate::before bypass; the only role exempt from the subset-authorization rules. */
    public const SUPER_ADMIN_ROLE = 'super_admin';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_buyer' => 'boolean',
            'is_seller' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Shared identity validation rules (name/email/phone). Keys are plain field names; callers
     * remap them to their own property names. `$ignoreId` excludes a row from the unique checks.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function identityRules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(self::class, 'email')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:32',
                Rule::unique(self::class, 'phone')->ignore($ignoreId)],
        ];
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Listings this user is selling. */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'seller_id');
    }

    /** Orders this user has placed as a buyer. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }
}
