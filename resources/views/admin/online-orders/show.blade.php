@extends('layouts.admin')

@section('title', $order->number)
@section('page_title', $order->number)

@section('content')
@php
    $next = $order->status->next($order->fulfillment_type);
    $isDelivery = $order->fulfillment_type === \App\Enums\FulfillmentType::Delivery;
    $canComplete = $order->status === \App\Enums\OrderStatus::OutForDelivery
        || ($order->status === \App\Enums\OrderStatus::Ready && ! $isDelivery);
@endphp

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.online-orders.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">← {{ __('shop.admin.navigation') }}</a>
    <span class="badge bg-{{ $order->status->colour() }} fs-6">{{ $order->status->label() }}</span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3" style="border-radius:1rem;">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">{{ __('shop.orders.items_title') }}</h6>
                @foreach($order->items as $item)
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ $item->quantity }} × {{ $item->name }}</span>
                        <span>{{ number_format($item->quantity * $item->unit_price) }}</span>
                    </div>
                @endforeach
                <hr>
                <div class="d-flex justify-content-between small"><span>{{ __('shop.cart.subtotal') }}</span><span>{{ number_format($order->subtotal) }}</span></div>
                @if($order->discount_amount > 0)
                    <div class="d-flex justify-content-between small text-success">
                        <span>{{ __('shop.cart.discount') }} {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</span>
                        <span>− {{ number_format($order->discount_amount) }}</span>
                    </div>
                @endif
                @if($order->delivery_fee > 0)
                    <div class="d-flex justify-content-between small"><span>{{ __('shop.checkout.delivery_row') }}</span><span>{{ number_format($order->delivery_fee) }}</span></div>
                @endif
                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>{{ __('shop.cart.total') }}</span><span>{{ number_format($order->total_amount) }} {{ __('SYP') }}</span>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">{{ __('shop.orders.history') }}</h6>
                @foreach($order->statusHistory as $entry)
                    <div class="d-flex justify-content-between small mb-1">
                        <span>{{ $entry->to_status->label() }}
                            <span class="text-muted">· {{ $entry->user?->name ?? __('shop.admin.customer') }}@if($entry->note) — {{ $entry->note }}@endif</span>
                        </span>
                        <span class="text-muted">{{ $entry->created_at->format('d M H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3" style="border-radius:1rem;">
            <div class="card-body p-4 small">
                <div class="fw-bold">{{ $order->customer?->name }}</div>
                <div class="text-muted mb-2">{{ $order->customer?->phone }} · {{ $order->customer?->email }}</div>
                <div class="fw-bold">{{ $order->fulfillment_type?->label() }}</div>
                @if($isDelivery && $order->delivery_address)
                    <div>{{ $order->delivery_address['recipient_name'] ?? '' }} · {{ $order->delivery_address['phone'] ?? '' }}</div>
                    <div class="text-muted">
                        {{ collect([$order->delivery_address['street'] ?? null, $order->delivery_address['building'] ?? null, $order->delivery_address['area'] ?? null, $order->delivery_address['city'] ?? null])->filter()->implode('، ') }}
                    </div>
                    @if(! empty($order->delivery_address['instructions']))
                        <div class="text-muted">{{ $order->delivery_address['instructions'] }}</div>
                    @endif
                @endif
                @if($order->customer_note)
                    <hr><div>📝 {{ $order->customer_note }}</div>
                @endif
                @if($order->cancellation_reason)
                    <hr><div class="text-danger">{{ __('shop.orders.cancel_reason') }}: {{ $order->cancellation_reason }}</div>
                @endif
            </div>
        </div>

        @if($order->status->isOpen())
            <div class="card border-0 shadow-sm mb-3" style="border-radius:1rem;">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('shop.admin.actions') }}</h6>

                    @if($next)
                        <form method="POST" action="{{ route('admin.online-orders.advance', $order->id) }}" class="mb-3">
                            @csrf
                            <input type="hidden" name="status" value="{{ $next->value }}">
                            <button class="btn btn-brand rounded-pill w-100">→ {{ $next->label() }}</button>
                        </form>
                    @endif

                    @if($canComplete)
                        <form method="POST" action="{{ route('admin.online-orders.complete', $order->id) }}" class="mb-3">
                            @csrf
                            <label class="form-label small">{{ __('shop.admin.cash_received') }}</label>
                            <div class="input-group">
                                <input type="number" name="cash_received" step="0.01" min="0" required
                                       value="{{ old('cash_received', (float) $order->total_amount) }}" class="form-control">
                                <button class="btn btn-gold">{{ __('shop.admin.complete') }}</button>
                            </div>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.online-orders.cancel', $order->id) }}">
                        @csrf
                        <input type="text" name="reason" maxlength="255" class="form-control form-control-sm mb-2"
                               placeholder="{{ __('shop.admin.cancel_reason') }}">
                        <button class="btn btn-sm btn-outline-danger rounded-pill w-100"
                                onclick="return confirm('{{ __('shop.orders.cancel_confirm') }}')">{{ __('shop.orders.cancel') }}</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
