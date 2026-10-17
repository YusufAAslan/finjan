<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Shop\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnlineOrderController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', 'string'],
            'fulfillment' => ['nullable', Rule::enum(FulfillmentType::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $request->query('status', 'open');

        $orders = Order::query()
            ->online()
            ->with(['customer:id,name,phone', 'statusHistory'])
            ->withCount('items')
            ->when($status === 'open', fn ($q) => $q->open())
            ->when(OrderStatus::tryFrom((string) $status), fn ($q, $s) => $q->where('status', $s->value))
            ->when($request->query('fulfillment'), fn ($q, $f) => $q->where('fulfillment_type', $f))
            ->when($request->query('search'), function ($q, string $term) {
                // Escape LIKE wildcards so "%" or "_" in a search cannot match everything.
                $like = addcslashes($term, '\\%_');
                $digits = ltrim(preg_replace('/\D/', '', $term) ?? '', '0');

                $q->where(function ($q) use ($like, $digits) {
                    $q->whereHas('customer', fn ($c) => $c
                        ->where('name', 'like', "%{$like}%")
                        ->orWhere('phone', 'like', "%{$like}%"));

                    if ($digits !== '') {
                        $q->orWhere('id', (int) $digits);
                    }
                });
            })
            // Oldest first for the live queue, newest first for history.
            ->orderBy('id', $status === 'open' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        $counts = Order::query()->online()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $openCount = collect(OrderStatus::openValues())->sum(fn (string $value) => (int) ($counts[$value] ?? 0));

        return view('admin.online-orders.index', compact('orders', 'counts', 'openCount', 'status'));
    }

    public function show(int $id): View
    {
        $order = Order::query()
            ->online()
            ->with(['customer', 'items', 'payments', 'statusHistory.user', 'employee'])
            ->findOrFail($id);

        return view('admin.online-orders.show', compact('order'));
    }

    public function advance(Request $request, int $id, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $order = Order::query()->online()->findOrFail($id);

        $order = $workflow->advance($order, OrderStatus::from($data['status']), $request->user());

        return back()->with('success', __('shop.admin.moved', ['number' => $order->number, 'status' => $order->status->label()]));
    }

    public function complete(Request $request, int $id, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['cash_received' => ['required', 'numeric', 'gt:0']]);
        $order = Order::query()->online()->findOrFail($id);

        $order = $workflow->complete($order, $request->user(), (float) $data['cash_received']);
        $change = max(0, round((float) $data['cash_received'] - (float) $order->total_amount, 2));

        return redirect()->route('admin.online-orders.show', $order->id)
            ->with('success', __('shop.admin.completed', ['number' => $order->number, 'change' => number_format($change, 2)]));
    }

    public function cancel(Request $request, int $id, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $order = Order::query()->online()->findOrFail($id);

        $order = $workflow->cancel($order, $request->user(), $data['reason'] ?? null);

        return redirect()->route('admin.online-orders.show', $order->id)
            ->with('success', __('shop.admin.cancelled', ['number' => $order->number]));
    }
}
