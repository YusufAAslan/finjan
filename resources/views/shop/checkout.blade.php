@extends('layouts.app')

@section('title', __('shop.checkout.title'))

@section('content')
@php
    $deliveryEnabled = (bool) config('business.shop.delivery_enabled');
    $selected = old('fulfillment_type', 'pickup');
    $minimum = (float) config('business.shop.delivery_min_order');
    $deliveryAllowed = $deliveryEnabled && $delivery->subtotal - $delivery->discount >= $minimum;
@endphp
<div class="container py-5" style="max-width:1000px;">
    <h1 class="h3 fw-bold mb-4" style="color:var(--fg-blue);">{{ __('shop.checkout.title') }}</h1>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.place') }}" id="checkoutForm">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                {{-- Fulfilment --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">{{ __('shop.checkout.how') }}</h2>

                        <label class="d-flex gap-3 align-items-start p-3 border rounded-3 mb-2" style="cursor:pointer;">
                            <input type="radio" name="fulfillment_type" value="pickup" class="form-check-input mt-1"
                                   {{ $selected === 'pickup' ? 'checked' : '' }} data-fulfillment>
                            <span>
                                <span class="fw-bold d-block">🏪 {{ __('shop.fulfillment.pickup') }}</span>
                                <span class="small text-muted">{{ __('shop.checkout.pickup_help') }}</span>
                            </span>
                        </label>

                        <label class="d-flex gap-3 align-items-start p-3 border rounded-3 {{ $deliveryAllowed ? '' : 'opacity-50' }}"
                               style="cursor:{{ $deliveryAllowed ? 'pointer' : 'not-allowed' }};">
                            <input type="radio" name="fulfillment_type" value="delivery" class="form-check-input mt-1"
                                   {{ $selected === 'delivery' ? 'checked' : '' }} data-fulfillment
                                   {{ $deliveryAllowed ? '' : 'disabled' }}>
                            <span>
                                <span class="fw-bold d-block">🛵 {{ __('shop.fulfillment.delivery') }}</span>
                                <span class="small text-muted">
                                    @if(! $deliveryEnabled)
                                        {{ __('shop.checkout.delivery_disabled') }}
                                    @elseif(! $deliveryAllowed)
                                        {{ __('shop.checkout.delivery_minimum', ['amount' => number_format($minimum)]) }}
                                    @elseif($delivery->freeDelivery)
                                        {{ __('shop.checkout.delivery_free') }}
                                    @else
                                        {{ __('shop.checkout.delivery_fee', ['amount' => number_format($delivery->deliveryFee)]) }}
                                    @endif
                                </span>
                            </span>
                        </label>
                        @error('fulfillment_type') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Address (delivery only) --}}
                <div class="card border-0 shadow-sm mb-4 {{ $selected === 'delivery' ? '' : 'd-none' }}"
                     style="border-radius:1rem;" id="addressCard">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 fw-bold mb-0">{{ __('shop.checkout.address') }}</h2>
                            <a href="{{ route('member.addresses.create') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                                ＋ {{ __('shop.addresses.add') }}
                            </a>
                        </div>
                        @forelse($addresses as $address)
                            <label class="d-flex gap-3 align-items-start p-3 border rounded-3 mb-2" style="cursor:pointer;">
                                <input type="radio" name="address_id" value="{{ $address->id }}" class="form-check-input mt-1"
                                       {{ (string) old('address_id', $addresses->firstWhere('is_default', true)?->id) === (string) $address->id ? 'checked' : '' }}>
                                <span>
                                    <span class="fw-bold">{{ $address->label }}</span>
                                    @if($address->is_default)<span class="badge bg-warning text-dark ms-1">{{ __('shop.addresses.default') }}</span>@endif
                                    <span class="d-block small">{{ $address->recipient_name }} · {{ $address->phone }}</span>
                                    <span class="d-block small text-muted">{{ $address->oneLine() }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-muted small mb-0">{{ __('shop.checkout.no_addresses') }}</p>
                        @endforelse
                        @error('address_id') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Note --}}
                <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                    <div class="card-body p-4">
                        <label class="form-label fw-bold" for="note">{{ __('shop.fields.note') }}</label>
                        <textarea id="note" name="note" rows="2" maxlength="500"
                                  class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">{{ __('shop.checkout.payment_note') }}</div>
                    </div>
                </div>
            </div>

            {{-- Summary --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">{{ __('shop.cart.summary') }}</h2>
                        @foreach($pickup->lines as $line)
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $line->quantity }} × {{ $line->product->name }}</span>
                                <span>{{ number_format($line->total()) }}</span>
                            </div>
                        @endforeach
                        <hr>
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ __('shop.cart.subtotal') }}</span>
                            <span>{{ number_format($pickup->subtotal) }}</span>
                        </div>
                        @if($pickup->discount > 0)
                            <div class="d-flex justify-content-between mb-1 text-success">
                                <span>{{ __('shop.cart.discount') }} ({{ $pickup->coupon?->code }})</span>
                                <span>− {{ number_format($pickup->discount) }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between mb-1 {{ $delivery->deliveryFee > 0 ? '' : 'text-success' }}"
                             id="deliveryRow" style="display:none!important;">
                            <span>{{ __('shop.checkout.delivery_row') }}</span>
                            <span>{{ $delivery->deliveryFee > 0 ? number_format($delivery->deliveryFee) : __('shop.checkout.free') }}</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                            <span>{{ __('shop.cart.total') }}</span>
                            <span><span id="grandTotal" data-pickup="{{ number_format($pickup->total) }}"
                                        data-delivery="{{ number_format($delivery->total) }}">{{ number_format($pickup->total) }}</span> {{ __('SYP') }}</span>
                        </div>
                        <button type="submit" class="btn btn-gold rounded-pill w-100 mt-3" id="placeOrderBtn">
                            {{ __('shop.checkout.place') }}
                        </button>
                        <a href="{{ route('cart.show') }}" class="btn btn-link w-100 mt-1">{{ __('shop.checkout.back_to_cart') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('checkoutForm');
    var card = document.getElementById('addressCard');
    var row = document.getElementById('deliveryRow');
    var total = document.getElementById('grandTotal');

    function sync() {
        var type = form.querySelector('[name=fulfillment_type]:checked');
        var delivery = type && type.value === 'delivery';
        card.classList.toggle('d-none', !delivery);
        row.style.setProperty('display', delivery ? 'flex' : 'none', 'important');
        total.textContent = delivery ? total.dataset.delivery : total.dataset.pickup;
    }

    form.querySelectorAll('[data-fulfillment]').forEach(function (el) { el.addEventListener('change', sync); });
    sync();

    // One click, one order: the server also guards against this, but don't invite it.
    form.addEventListener('submit', function () {
        var btn = document.getElementById('placeOrderBtn');
        btn.disabled = true;
    });
})();
</script>
@endpush
