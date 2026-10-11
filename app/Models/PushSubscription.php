<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'endpoint', 'public_key', 'auth_token', 'content_encoding', 'locale', 'user_agent',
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

    /** Subscriptions whose owner may currently receive notifications (active members). */
    public function scopeDeliverable(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $user) => $user->where('role', 'member')->where('is_active', true));
    }

    public function endpointHost(): string
    {
        return strtolower((string) parse_url($this->endpoint, PHP_URL_HOST));
    }

    public function hasAllowedEndpoint(): bool
    {
        if (parse_url($this->endpoint, PHP_URL_SCHEME) !== 'https') {
            return false;
        }

        $host = $this->endpointHost();

        foreach (config('services.webpush.allowed_hosts', []) as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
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
