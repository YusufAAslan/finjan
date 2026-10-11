<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    /** user_id and is_default are assigned explicitly (never from request input). */
    protected $fillable = [
        'label', 'recipient_name', 'phone', 'city', 'area', 'street', 'building', 'instructions',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Immutable copy stored on an order, so later edits or deletes never change past orders. */
    public function snapshot(): array
    {
        return $this->only([
            'recipient_name', 'phone', 'city', 'area', 'street', 'building', 'instructions',
        ]);
    }

    public function oneLine(): string
    {
        return collect([$this->street, $this->building, $this->area, $this->city])
            ->filter()
            ->implode('، ');
    }
}
