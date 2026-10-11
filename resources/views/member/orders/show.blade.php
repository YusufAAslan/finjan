@extends('layouts.member')

@section('title', $order->number)

@section('content')
@php
    $isDelivery = $order->fulfillment_type === \App\Enums\FulfillmentType::Delivery;
    $steps = collect([
        \App\Enums\OrderStatus::Pending,
        \App\Enums\OrderStatus::Confirmed,
        \App\Enums\OrderStatus::Preparing,
        \App\Enums\OrderStatus::Ready,
        ...($isDelivery ? [\App\Enums\OrderStatus::OutForDelivery] : []),
        \App\Enums\OrderStatus::Completed,
    ]);
    $reached = $order->statusHistory->pluck('to_status')->map(fn ($s) => $s->value)->all();
    $closedEarly = in_array($order->status->value, ['cancelled', 'refunded'], true);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0" style="color:var(--fg-blue);">🧾 {{ $order->number }}</h1>
    <span class="badge bg-{{ $order->status->colour() }} fs-6">{{ $order->status->label() }}</span>
</div>

{{-- Progress --}}
@if($order->isOnline() && ! $closedEarly)
<div class="card border-0 shadow-sm mb-3" style="border-radius:1rem;">
    <div class="card-body p-4">
        <div class="order-steps">
            @foreach($steps as $step)
                @php($done = in_array($step->value, $reached, true) || $order->status === $step)
                <div class="order-step {{ $done ? 'done' : '' }} {{ $order->status === $step ? 'current' : '' }}">
                    <span class="dot"></span>
                    <span class="label">{{ $step->label() }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

@if($order->status === \App\Enums\OrderStatus::Cancelled && $order->cancellation_reason)
    <div class="alert alert-secondary">{{ __('shop.orders.cancel_reason') }}: {{ $order->cancellation_reason }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">{{ __('shop.orders.items_title') }}</h2>
                @foreach($order->items as $item)
                    <div class="d-flex justify-content-between small mb-2">
                        <span>{{ $item->quantity }} × {{ $item->name }}</span>
                        <span>{{ number_format($item->quantity * $item->unit_price) }}</span>
                    </div>
                @endforeach
                <hr>
                <div class="d-flex justify-content-between small mb-1">
                    <span>{{ __('shop.cart.subtotal') }}</span><span>{{ number_format($order->subtotal) }}</span>
                </div>
                @if($order->discount_amount > 0)
                    <div class="d-flex justify-content-between small mb-1 text-success">
                        <span>{{ __('shop.cart.discount') }} @if($order->coupon_code)({{ $order->coupon_code }})@endif</span>
                        <span>− {{ number_format($order->discount_amount) }}</span>
                    </div>
                @endif
                @if($order->delivery_fee > 0)
                    <div class="d-flex justify-content-between small mb-1">
                        <span>{{ __('shop.checkout.delivery_row') }}</span><span>{{ number_format($order->delivery_fee) }}</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>{{ __('shop.cart.total') }}</span><span>{{ number_format($order->total_amount) }} {{ __('SYP') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3" style="border-radius:1rem;">
            <div class="card-body p-4 small">
                @if($order->fulfillment_type)
                    <div class="fw-bold mb-1">{{ $order->fulfillment_type->label() }}</div>
                @endif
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
                    <hr>
                    <div class="text-muted">{{ __('shop.fields.note') }}: {{ $order->customer_note }}</div>
                @endif
                <hr>
                <div class="text-muted">{{ __('shop.orders.payment') }}: {{ __('shop.orders.cash') }}</div>
            </div>
        </div>

        @if($order->isOnline() && $order->status === \App\Enums\OrderStatus::Pending)
            <form method="POST" action="{{ route('member.orders.cancel', $order->id) }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger rounded-pill w-100"
                        onclick="return confirm('{{ __('shop.orders.cancel_confirm') }}')">
                    {{ __('shop.orders.cancel') }}
                </button>
            </form>
        @endif
    </div>
</div>

@if($order->statusHistory->isNotEmpty())
<div class="card border-0 shadow-sm mt-3" style="border-radius:1rem;">
    <div class="card-body p-4">
        <h2 class="h6 fw-bold mb-3">{{ __('shop.orders.history') }}</h2>
        @foreach($order->statusHistory as $entry)
            <div class="d-flex justify-content-between small mb-1">
                <span>{{ $entry->to_status->label() }}@if($entry->note) <span class="text-muted">— {{ $entry->note }}</span>@endif</span>
                <span class="text-muted">{{ $entry->created_at->format('d M H:i') }}</span>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection
