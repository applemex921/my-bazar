<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'address', 'avatar'];

    /** People who joined by OTP or Google have no password of their own yet. */
    protected $attributes = ['has_password' => true, 'role' => 'customer', 'is_blocked' => false];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'has_password' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    /** The main admin, who can do everything. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Anyone who works in the panel: admin, manager or seller. */
    public function isStaff(): bool
    {
        return $this->isAdmin() || isset(Permissions::ROLES[$this->role]);
    }

    public function allows(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, Permissions::of((string) $this->role), true);
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Main admin' : (Permissions::ROLES[$this->role] ?? 'Customer');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function specialDays(): HasMany
    {
        return $this->hasMany(SpecialDay::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }
}
