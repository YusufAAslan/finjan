<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;

class PruneGuestCarts extends Command
{
    protected $signature = 'shop:prune-carts';

    protected $description = 'Delete carts of visitors who never signed in and have been idle for a while';

    public function handle(): int
    {
        $days = max(1, (int) config('business.shop.guest_cart_days'));

        $deleted = Cart::query()
            ->whereNull('user_id')
            ->where('updated_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Deleted {$deleted} guest cart(s) idle for more than {$days} days.");

        return self::SUCCESS;
    }
}
