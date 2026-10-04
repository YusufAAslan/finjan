<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotIntent extends Model
{
    protected $fillable = ['key', 'description', 'tool', 'is_active', 'priority'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'priority' => 'integer'];
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(BotKeyword::class, 'intent_id');
    }
}
