<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Shop\CartPricer;
use App\Shop\CartService;
use App\Shop\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly CartPricer $pricer,
        private readonly CouponService $coupons,
    ) {}

    public function show(Request $request): View
    {
        $summary = $this->pricer->summarize($this->carts->current(), $this->member($request));
        session([CartService::COUNT_KEY => $summary->itemCount()]); // heals a badge left stale by another device

        return view('shop.cart', compact('summary'));
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $cap = (int) config('business.shop.max_item_quantity');
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.$cap],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);

        try {
            $this->carts->add($product, (int) ($data['quantity'] ?? 1), $data['note'] ?? null);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first();

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'count' => $this->carts->count()], 422)
                : back()->with('error', $message);
        }

        $message = __('shop.cart.added', ['name' => $product->name]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'count' => $this->carts->count()])
            : back()->with('success', $message);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:'.(int) config('business.shop.max_item_quantity')],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->carts->update($product, (int) $data['quantity'], $data['note'] ?? null);
        } catch (ValidationException $e) {
            return redirect()->route('cart.show')->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('cart.show');
    }

    public function remove(Product $product): RedirectResponse
    {
        $this->carts->remove($product);

        return redirect()->route('cart.show')->with('success', __('shop.cart.removed'));
    }

    public function clear(): RedirectResponse
    {
        $this->carts->clear();

        return redirect()->route('cart.show')->with('success', __('shop.cart.cleared'));
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $cart = $this->carts->current();
        $summary = $this->pricer->summarize($cart, $this->member($request));
        if ($cart === null || $summary->isEmpty()) {
            return redirect()->route('cart.show')->with('error', __('shop.cart.empty'));
        }

        $coupon = $this->coupons->resolve($data['code'], $this->member($request), $summary->subtotal);
        $cart->forceFill(['coupon_id' => $coupon->id])->save();

        return redirect()->route('cart.show')->with('success', __('shop.coupon.applied', ['code' => $coupon->code]));
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->carts->current()?->forceFill(['coupon_id' => null])->save();

        return redirect()->route('cart.show')->with('success', __('shop.coupon.removed'));
    }

    private function member(Request $request): ?User
    {
        $user = $request->user();

        return $user && $user->isMember() ? $user : null;
    }
}
