<?php

namespace App\Models;

use App\Bot\NLP\Normalizer;
use Illuminate\Database\Eloquent\Model;

class BotStopword extends Model
{
    protected $fillable = ['word', 'language'];

    protected static function booted(): void
    {
        static::saving(fn (self $stopword) => $stopword->word_normalized = Normalizer::normalize($stopword->word));
    }
}
