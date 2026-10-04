<?php

namespace App\Models;

use App\Bot\NLP\Normalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAlias extends Model
{
    protected $fillable = ['product_id', 'alias', 'language'];

    protected static function booted(): void
    {
        static::saving(fn (self $alias) => $alias->alias_normalized = Normalizer::normalize($alias->alias));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
