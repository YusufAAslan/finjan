<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name_ar', 'name_en',
        'description_ar', 'description_en',
        'price', 'stock_quantity', 'image', 'is_featured', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price'       => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_featured' => 'boolean',
            'is_active'   => 'boolean',
        ];
    }

    // ─── Localized accessors ──────────────────────────────────────────────────

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_ar;
    }

    public function getDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'en' ? $this->description_en : $this->description_ar;
    }

    /** Returns the public URL of the product image, or a branded placeholder. */
    public function getImageUrlAttribute(): string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : asset('images/product-placeholder.png');
    }

    // ─── Stock (online ordering) ──────────────────────────────────────────────

    /** NULL stock means unlimited (made to order). */
    public function tracksStock(): bool
    {
        return $this->stock_quantity !== null;
    }

    public function getIsSoldOutAttribute(): bool
    {
        return $this->tracksStock() && $this->stock_quantity < 1;
    }

    /** Highest quantity a customer can order right now, honouring the per-line cap. */
    public function maxOrderable(): int
    {
        $cap = (int) config('business.shop.max_item_quantity', 20);

        return $this->tracksStock() ? max(0, min($cap, $this->stock_quantity)) : $cap;
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive($query)   { return $query->where('is_active', true); }
    public function scopeFeatured($query) { return $query->where('is_featured', true); }
}
