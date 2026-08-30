<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckoutRequest;
use App\Models\Product;
use App\Models\User;
use App\Sales\CheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function index(): View
    {
        return view('admin.checkout.index', [
            'products' => Product::query()
                ->with('category')
                ->active()
                ->orderBy('category_id')
                ->orderBy('sort_order')
                ->get(),
            'members' => User::query()
                ->where('role', 'member')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'member_card_number']),
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): RedirectResponse
    {
        $order = $checkout->checkout(
            $request->user(),
            $request->validated('items'),
            (float) ($request->validated('discount_amount') ?? 0),
            (float) $request->validated('cash_received'),
            $request->validated('customer_id'),
        );
        $payment = $order->payments->first();

        return redirect()->route('admin.checkout.index')->with([
            'success' => __('checkout.messages.completed'),
            'completed_sale' => [
                'order_id' => $order->id,
                'total' => $order->total_amount,
                'cash_received' => $payment->metadata['cash_received'],
                'change_given' => $payment->metadata['change_given'],
            ],
        ]);
    }
}
