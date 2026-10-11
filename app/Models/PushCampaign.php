<?php

namespace App\Models;

use App\Push\PushMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushCampaign extends Model
{
    public const DRAFT = 'draft';

    public const QUEUED = 'queued';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    /** Status, counts, actors and timestamps are set explicitly by the send flow. */
    protected $fillable = ['title_ar', 'title_en', 'body_ar', 'body_en', 'url'];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function messageFor(string $locale): PushMessage
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';

        return new PushMessage(
            title: $this->{"title_{$locale}"},
            body: $this->{"body_{$locale}"},
            url: $this->url,
            // One notification per campaign per device, even if a delivery is repeated.
            tag: "campaign-{$this->id}",
            lang: $locale,
        );
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
