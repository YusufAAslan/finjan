<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Product extends Model
{
    public const CATALOG_CACHE_KEY = 'catalog.public';

    /** Placeholder artwork (public/images/placeholders/{type}.svg), first match wins. */
    private const PLACEHOLDER_KEYWORDS = [
        'dallah' => ['arabic', 'traditional', 'عربي', 'دلة', 'قهوه'],
        'cold' => ['cold', 'frappe', 'frappé', 'iced', 'juice', 'بارد', 'مثلج', 'عصير', 'سموثي'],
        'sweet' => ['sweet', 'maamoul', 'dessert', 'pastry', 'حلوى', 'معمول', 'كعك', 'حلويات', 'بسكويت'],
    ];

    protected $fillable = [
        'category_id', 'name_ar', 'name_en',
        'description_ar', 'description_en',
        'price', 'stock_quantity', 'image', 'is_featured', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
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
            ? asset('storage/'.$this->image)
            : asset("images/placeholders/{$this->placeholder_type}.svg");
    }

    /** dallah | cold | sweet | espresso, guessed from the category and product names. */
    public function getPlaceholderTypeAttribute(): string
    {
        $text = Str::lower(implode(' ', [
            $this->category?->slug, $this->category?->name_en, $this->category?->name_ar,
            $this->name_en, $this->name_ar,
        ]));

        foreach (self::PLACEHOLDER_KEYWORDS as $type => $keywords) {
            if (Str::contains($text, $keywords)) {
                return $type;
            }
        }

        return 'espresso';
    }

    // ─── Public catalog (menu + home) ─────────────────────────────────────────

    /**
     * Active categories and products for the public pages. Cached for a minute and cleared
     * after every committed change to the catalog or to stock (see forgetCatalog()); stock is
     * always re-checked under a lock when ordering.
     */
    public static function catalog(): array
    {
        return Cache::remember(self::CATALOG_CACHE_KEY, 60, fn () => [
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'products' => static::with('category')->active()->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Drops the cached catalog once the current transaction commits (at once outside one), so a
     * request that reads in the meantime cannot cache the old rows again. Writes that skip model
     * events, such as query-builder increments, must call this themselves.
     */
    public static function forgetCatalog(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::CATALOG_CACHE_KEY));
    }

    protected static function booted(): void
    {
        $forget = fn () => static::forgetCatalog();

        static::created($forget);
        static::updated($forget); // also fired by $product->increment() / decrement(), unlike `saved`
        static::deleted($forget);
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
}
