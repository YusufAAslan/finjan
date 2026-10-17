@extends('layouts.member')

@section('title', __('shop.nav.my_orders'))

@section('content')
<h1 class="h4 fw-bold mb-3" style="color:var(--fg-blue);">🧾 {{ __('shop.nav.my_orders') }}</h1>

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-body p-0">
        @forelse($orders as $order)
            <a href="{{ route('member.orders.show', $order->id) }}"
               class="d-flex justify-content-between align-items-center p-3 text-decoration-none text-body {{ ! $loop->last ? 'border-bottom' : '' }}">
                <div>
                    <div class="fw-bold">{{ $order->number }}</div>
                    <div class="small text-muted">
                        {{ ($order->placed_at ?? $order->created_at)->format('d M Y H:i') }}
                        · {{ trans_choice('shop.orders.items', $order->items_count, ['count' => $order->items_count]) }}
                        @if($order->fulfillment_type) · {{ $order->fulfillment_type->label() }} @endif
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold">{{ number_format($order->total_amount) }} {{ __('SYP') }}</div>
                    <span class="badge bg-{{ $order->status->colour() }}">{{ $order->status->label() }}</span>
                </div>
            </a>
        @empty
            <div class="text-center py-5">
                <p class="text-muted">{{ __('shop.orders.none') }}</p>
                <a href="{{ route('menu') }}" class="btn btn-gold rounded-pill px-4">{{ __('shop.cart.browse_menu') }}</a>
            </div>
        @endforelse
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white border-0">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
