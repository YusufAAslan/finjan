<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyPointsHistory extends Model
{
    protected $table = 'loyalty_points_history';

    protected $fillable = [
        'user_id', 'order_id', 'points', 'type', 'description', 'balance_after', 'created_by',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
