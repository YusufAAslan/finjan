<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Shop\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()
            ->withCount('items')
            ->latest('id')
            ->paginate(10);

        return view('member.orders.index', compact('orders'));
    }

    public function show(Request $request, int $id): View
    {
        // Scoped to the signed-in member in the query itself: someone else's order is a 404.
        $order = $request->user()->orders()
            ->with(['items', 'payments', 'statusHistory'])
            ->findOrFail($id);

        return view('member.orders.show', compact('order'));
    }

    public function cancel(Request $request, int $id, OrderWorkflow $workflow): RedirectResponse
    {
        $order = $request->user()->orders()->findOrFail($id);

        $workflow->cancel($order, $request->user(), __('shop.workflow.cancelled_by_customer'));

        return redirect()->route('member.orders.show', $order->id)
            ->with('success', __('shop.orders.cancelled'));
    }
}
