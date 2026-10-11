<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    /**
     * Ownership (user_id) is privileged and must be assigned explicitly.
     * endpoint_hash is always derived from endpoint.
     */
    protected $fillable = [
        'endpoint', 'public_key', 'auth_token', 'content_encoding', 'user_agent',
    ];

    protected $hidden = ['public_key', 'auth_token'];

    protected function casts(): array
    {
        return [
            'public_key' => 'encrypted',
            'auth_token' => 'encrypted',
            'last_used_at' => 'datetime',
        ];
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    protected function endpoint(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => [
                'endpoint' => $value,
                'endpoint_hash' => self::hashEndpoint($value),
            ],
        );
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
