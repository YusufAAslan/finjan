<?php

namespace App\Models;

use App\Bot\NLP\Normalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotKeyword extends Model
{
    public const MATCH_TYPES = ['exact', 'phrase', 'word', 'prefix'];

    protected $fillable = ['intent_id', 'phrase', 'language', 'weight', 'match_type', 'is_active'];

    protected function casts(): array
    {
        return ['weight' => 'float', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $keyword) => $keyword->phrase_normalized = Normalizer::normalize($keyword->phrase));
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(BotIntent::class, 'intent_id');
    }
}
