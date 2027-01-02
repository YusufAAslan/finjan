<?php

namespace App\Models;

use App\Enums\CupReadingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One "Cup's Secret" request: its answer, and the AI credits it cost. The photo is never stored. */
class CupReading extends Model
{
    protected $fillable = [
        'user_id', 'idempotency_key', 'status', 'credits',
        'title_ar', 'title_en', 'reading_ar', 'reading_en', 'product_id',
    ];

    protected function casts(): array
    {
        return ['status' => CupReadingStatus::class, 'credits' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getTitleAttribute(): ?string
    {
        return app()->getLocale() === 'en' ? $this->title_en : $this->title_ar;
    }

    public function getReadingAttribute(): ?string
    {
        return app()->getLocale() === 'en' ? $this->reading_en : $this->reading_ar;
    }
}
