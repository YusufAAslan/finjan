<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * Mass-assignable fields only. Privileged attributes (role, points_balance,
     * member_card_number, is_active) must be set via explicit assignment.
     */
    protected $fillable = [
        'name', 'email', 'phone', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ─── Role helpers ────────────────────────────────────────────────────────

    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isStaff(): bool   { return $this->role === 'staff'; }
    public function isMember(): bool  { return $this->role === 'member'; }

    // ─── Membership card ─────────────────────────────────────────────────────

    /**
     * Generate a unique FNG-prefixed member card number on creation.
     */
    public static function generateCardNumber(): string
    {
        do {
            $number = 'FNG-' . strtoupper(Str::random(8));
        } while (self::where('member_card_number', $number)->exists());

        return $number;
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function loyaltyHistory()
    {
        return $this->hasMany(LoyaltyPointsHistory::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Order::class, 'employee_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }
}
