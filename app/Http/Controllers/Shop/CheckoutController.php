<?php

namespace App\Http\Controllers\Shop;

use App\Enums\FulfillmentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Models\Order;
use App\Shop\CartPricer;
use App\Shop\CartService;
use App\Shop\OnlineCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly CartPricer $pricer,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cart = $this->carts->current();

        $pickup = $this->pricer->summarize($cart, $user, FulfillmentType::Pickup);
        if ($pickup->isEmpty()) {
            return redirect()->route('cart.show')->with('info', __('shop.cart.empty'));
        }
        if (! $pickup->canCheckout()) {
            return redirect()->route('cart.show')->with('error', $pickup->couponProblem ?? $pickup->issues()->first());
        }

        $delivery = $this->pricer->withFulfillment($pickup, FulfillmentType::Delivery);
        $addresses = $user->addresses()->orderByDesc('is_default')->orderBy('id')->get();

        return view('shop.checkout', compact('pickup', 'delivery', 'addresses'));
    }

    public function place(PlaceOrderRequest $request, OnlineCheckoutService $checkout): RedirectResponse
    {
        $user = $request->user();

        try {
            $order = $checkout->place(
                $user,
                FulfillmentType::from($request->validated('fulfillment_type')),
                $request->validated('address_id') !== null ? (int) $request->validated('address_id') : null,
                $request->validated('note'),
            );
        } catch (ValidationException $e) {
            // A double-clicked button: the first request already placed the order, so send the
            // customer to it instead of showing an "empty cart" error.
            $justPlaced = isset($e->errors()['cart'])
                ? Order::query()->online()
                    ->where('customer_id', $user->id)
                    ->where('placed_at', '>=', now()->subMinute())
                    ->latest('id')
                    ->first()
                : null;

            if ($justPlaced !== null) {
                $this->carts->forgetCount();

                return redirect()->route('member.orders.show', $justPlaced->id);
            }

            throw $e;
        }

        $this->carts->forgetCount(); // the cart was emptied by the order

        return redirect()
            ->route('member.orders.show', $order->id)
            ->with('success', __('shop.checkout.placed', ['number' => $order->number]));
    }
}
