<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * Mass-assignable attributes.
     *
     * SECURITY NOTE — three fields here require special care:
     *   • `role`               — only ever set to a hard-coded value in controller code,
     *                            never from raw user input.
     *   • `points_balance`     — only written by MemberController::store() (initial value)
     *                            and adjustPoints() (atomic DB transaction).
     *   • `member_card_number` — always generated server-side via generateCardNumber().
     *
     * All three are in $fillable because User::create() uses them internally.
     * They are NEVER passed through $request->validated() or $request->all().
     */
    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role',
        'points_balance', 'member_card_number', 'is_active',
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
    // Use Spatie's hasRole() so these helpers stay in sync with the RBAC source
    // of truth (model_has_roles) rather than the denormalised `role` column.

    public function isAdmin(): bool   { return $this->hasRole('admin'); }
    public function isStaff(): bool   { return $this->hasRole('staff'); }
    public function isMember(): bool  { return $this->hasRole('member'); }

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
}
