<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckoutRequest;
use App\Models\Product;
use App\Models\User;
use App\Sales\CheckoutService;
use App\Sales\MemberQrToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
            // Only the member re-selected after a validation error; the rest come from search().
            'selectedMember' => old('customer_id')
                ? User::query()->where('role', 'member')->find(old('customer_id'), ['id', 'name', 'member_card_number'])
                : null,
        ]);
    }

    /** Typeahead for the cashier: active members whose card, phone or name starts with the term. */
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = addcslashes($term, '\\%_').'%';

        return response()->json(
            User::query()
                ->where('role', 'member')
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('member_card_number', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('name', 'like', $like))
                ->orderBy('name')
                ->limit(10)
                ->get(['id', 'name', 'member_card_number'])
                ->map(fn (User $member) => [
                    'id' => $member->id,
                    'label' => $member->name.($member->member_card_number ? " — {$member->member_card_number}" : ''),
                ]),
        );
    }

    public function scan(Request $request, MemberQrToken $tokens): JsonResponse
    {
        $member = $tokens->resolve((string) $request->validate([
            'token' => ['required', 'string', 'max:64'],
        ])['token']);

        if (! $member) {
            return response()->json(['message' => __('checkout.scan.invalid')], 422);
        }

        return response()->json([
            'id' => $member->id,
            'name' => $member->name,
            'points_balance' => $member->points_balance,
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
