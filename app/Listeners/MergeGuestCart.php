<?php

namespace App\Listeners;

use App\Shop\CartService;
use Illuminate\Auth\Events\Login;

/** Keeps what a visitor put in the cart when they sign in or register. */
class MergeGuestCart
{
    public function __construct(private readonly CartService $carts) {}

    public function handle(Login $event): void
    {
        if ($event->user->isMember()) {
            $this->carts->mergeGuestCart($event->user);
        }
    }
}
