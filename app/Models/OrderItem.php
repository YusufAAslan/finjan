<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'category_id',
        'product_name_en',
        'product_name_ar',
        'category_name_en',
        'category_name_ar',
        'quantity',
        'unit_price',
    ];

    /** Product name as it was when the order was placed, in the visitor's language. */
    public function getNameAttribute(): string
    {
        $ar = (string) $this->product_name_ar;
        $en = (string) $this->product_name_en;

        return app()->getLocale() === 'ar' ? ($ar ?: $en) : ($en ?: $ar);
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item): void {
            if ((int) $item->quantity < 1 || (float) $item->unit_price < 0) {
                throw new DomainException('Order items require a positive quantity and non-negative unit price.');
            }

            $item->line_total = round((int) $item->quantity * (float) $item->unit_price, 2);
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
