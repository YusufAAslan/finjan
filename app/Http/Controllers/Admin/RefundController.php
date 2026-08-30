<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Sales\PaymentRefundService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $orders = Order::query()
            ->with(['employee', 'customer', 'payments'])
            ->completedSales()
            ->when($search !== '', function ($query) use ($search): void {
                if (ctype_digit($search)) {
                    $query->where('id', (int) $search);
                } else {
                    $query->where(function ($inner) use ($search): void {
                        $inner->whereHas('employee', fn ($employee) => $employee
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                            ->orWhereHas('customer', fn ($customer) => $customer
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%"));
                    });
                }
            })
            ->latest('completed_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.refunds.index', compact('orders', 'search'));
    }

    public function show(Order $order): View
    {
        $order->load(['employee', 'customer', 'items', 'payments']);

        return view('admin.refunds.show', [
            'order' => $order,
            'refundablePayments' => $order->payments->filter(fn (Payment $payment) => $payment->isRefundable()),
        ]);
    }

    public function store(RefundRequest $request, Order $order, PaymentRefundService $refunds): RedirectResponse
    {
        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->findOrFail($request->validated('payment_id'));

        $refunds->refund($payment, (float) $request->validated('refund_amount'));

        return redirect()
            ->route('admin.refunds.show', $order)
            ->with('success', __('refunds.messages.processed'));
    }
}
