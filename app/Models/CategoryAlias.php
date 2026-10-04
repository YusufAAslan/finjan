<?php

namespace App\Models;

use App\Bot\NLP\Normalizer;
use Illuminate\Database\Eloquent\Model;

class CategoryAlias extends Model
{
    protected $fillable = ['category_id', 'alias', 'language'];

    protected static function booted(): void
    {
        static::saving(fn (self $alias) => $alias->alias_normalized = Normalizer::normalize($alias->alias));
    }
}
