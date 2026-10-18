<?php

namespace App\Shop;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The shopper's cart. Members have one persistent cart (user based, follows them across
 * devices); visitors get a cart keyed by a random token kept in their session, which is
 * merged into the member cart on login.
 */
final class CartService
{
    public const SESSION_KEY = 'cart_token';

    public const COUNT_KEY = 'cart_count';

    private ?int $count = null;

    /** The current shopper's cart, optionally creating it. */
    public function current(bool $create = false): ?Cart
    {
        $user = auth()->user();

        if ($user !== null && $user->isMember()) {
            return $this->forUser($user, $create);
        }

        $token = session(self::SESSION_KEY);
        if (is_string($token) && $token !== '') {
            $cart = Cart::query()->where('token', $token)->first();
            if ($cart !== null) {
                return $cart;
            }
        }

        if (! $create) {
            return null;
        }

        $cart = new Cart;
        $cart->token = Str::random(40);
        $cart->save();
        session([self::SESSION_KEY => $cart->token]);

        return $cart;
    }

    public function forUser(User $user, bool $create = false): ?Cart
    {
        $cart = Cart::query()->where('user_id', $user->id)->first();

        if ($cart !== null || ! $create) {
            return $cart;
        }

        try {
            $cart = new Cart;
            $cart->user_id = $user->id;
            $cart->save();
        } catch (UniqueConstraintViolationException) {
            // Two requests created the cart at the same moment; use the winner.
            $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        }

        return $cart;
    }

    /**
     * Total units in the current cart (for the navbar badge). Kept in the session so ordinary
     * page views cost no queries; any cart change drops it and the next read recounts.
     */
    public function count(): int
    {
        return $this->count ??= (int) session()->get(self::COUNT_KEY, function (): int {
            $count = (int) $this->current()?->items()->sum('quantity');
            session([self::COUNT_KEY => $count]);

            return $count;
        });
    }

    /** Call after anything that changes the cart's contents. */
    public function forgetCount(): void
    {
        $this->count = null;
        session()->forget(self::COUNT_KEY);
    }

    public function add(Product $product, int $quantity = 1, ?string $note = null): CartItem
    {
        $this->assertOrderable($product);
        $cart = $this->current(create: true);

        return DB::transaction(function () use ($cart, $product, $quantity, $note): CartItem {
            $item = $cart->items()->where('product_id', $product->id)->lockForUpdate()->first();

            if ($item === null && $cart->items()->count() >= (int) config('business.shop.max_cart_lines')) {
                throw ValidationException::withMessages([
                    'quantity' => __('shop.cart.too_many_lines'),
                ]);
            }

            $total = ($item?->quantity ?? 0) + max(1, $quantity);
            $this->assertQuantity($product, $total);

            $item ??= new CartItem(['product_id' => $product->id]);
            $item->cart_id = $cart->id;
            $item->quantity = $total;
            if ($note !== null && trim($note) !== '') {
                $item->note = trim($note);
            }
            $item->save();
            $cart->touch();
            $this->forgetCount();

            return $item;
        });
    }

    /** Sets the exact quantity (0 removes the line) and the line note. */
    public function update(Product $product, int $quantity, ?string $note = null): void
    {
        $cart = $this->current();
        if ($cart === null) {
            return;
        }

        if ($quantity < 1) {
            $this->remove($product);

            return;
        }

        $this->assertOrderable($product);
        $this->assertQuantity($product, $quantity);

        $item = $cart->items()->where('product_id', $product->id)->first();
        if ($item === null) {
            return;
        }

        $item->quantity = $quantity;
        $item->note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $item->save();
        $cart->touch();
        $this->forgetCount();
    }

    public function remove(Product $product): void
    {
        $cart = $this->current();
        if ($cart === null) {
            return;
        }

        $cart->items()->where('product_id', $product->id)->delete();
        $cart->touch();
        $this->forgetCount();
    }

    public function clear(): void
    {
        $cart = $this->current();
        if ($cart === null) {
            return;
        }

        $cart->items()->delete();
        $cart->forceFill(['coupon_id' => null])->save();
        $this->forgetCount();
    }

    /** Moves a visitor's cart into the member's cart after sign-in. */
    public function mergeGuestCart(User $user): void
    {
        $this->forgetCount(); // the badge may now belong to a different cart

        $token = session(self::SESSION_KEY);
        if (! is_string($token) || $token === '') {
            return;
        }

        $guest = Cart::query()->where('token', $token)->whereNull('user_id')->first();
        session()->forget(self::SESSION_KEY);
        if ($guest === null) {
            return;
        }

        DB::transaction(function () use ($guest, $user): void {
            $cart = $this->forUser($user, create: true);
            $max = (int) config('business.shop.max_cart_lines');

            foreach ($guest->items()->with('product')->get() as $line) {
                $product = $line->product;
                if ($product === null || ! $product->is_active || $product->is_sold_out) {
                    continue;
                }

                $existing = $cart->items()->where('product_id', $product->id)->first();
                if ($existing === null && $cart->items()->count() >= $max) {
                    continue;
                }

                $existing ??= new CartItem(['product_id' => $product->id]);
                $existing->cart_id = $cart->id;
                $existing->quantity = min($product->maxOrderable(), ($existing->quantity ?? 0) + $line->quantity);
                $existing->note = $existing->note ?: $line->note;
                $existing->save();
            }

            if ($cart->coupon_id === null && $guest->coupon_id !== null) {
                $cart->coupon_id = $guest->coupon_id;
                $cart->save();
            }

            $guest->delete();
        });

        $this->forgetCount();
    }

    private function assertOrderable(Product $product): void
    {
        if (! $product->is_active) {
            throw ValidationException::withMessages(['quantity' => __('shop.cart.unavailable')]);
        }

        if ($product->is_sold_out) {
            throw ValidationException::withMessages(['quantity' => __('shop.cart.sold_out', ['name' => $product->name])]);
        }
    }

    private function assertQuantity(Product $product, int $quantity): void
    {
        $max = $product->maxOrderable();

        if ($quantity > $max) {
            throw ValidationException::withMessages([
                'quantity' => $product->tracksStock() && $product->stock_quantity <= $max
                    ? __('shop.cart.only_left', ['name' => $product->name, 'count' => $max])
                    : __('shop.cart.max_reached', ['max' => $max]),
            ]);
        }
    }
}
