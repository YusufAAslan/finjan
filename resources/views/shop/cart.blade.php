@extends('layouts.app')

@section('title', __('shop.cart.title'))

@section('content')
<div class="container py-5" style="max-width:1000px;">
    <h1 class="h3 fw-bold mb-4" style="color:var(--fg-blue);">🛒 {{ __('shop.cart.title') }}</h1>

    @if($summary->isEmpty())
        <div class="text-center py-5">
            <div style="font-size:3rem;">☕</div>
            <p class="text-muted my-3">{{ __('shop.cart.empty') }}</p>
            <a href="{{ route('menu') }}" class="btn btn-gold rounded-pill px-4">{{ __('shop.cart.browse_menu') }}</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                    <div class="card-body p-0">
                        @foreach($summary->lines as $line)
                            <div class="cart-line d-flex gap-3 align-items-center p-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                                <img src="{{ $line->product->image_url }}" alt="" loading="lazy"
                                     style="width:64px;height:64px;object-fit:cover;border-radius:12px;">
                                <div class="flex-grow-1">
                                    <div class="fw-bold">{{ $line->product->name }}</div>
                                    <div class="small text-muted">{{ number_format($line->unitPrice) }} {{ __('SYP') }}</div>
                                    @if($line->issue)
                                        <div class="small text-danger">⚠ {{ $line->issue }}</div>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('cart.update', $line->product) }}"
                                      class="d-flex align-items-center gap-1">
                                    @csrf @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $line->quantity }}"
                                           min="0" max="{{ config('business.shop.max_item_quantity') }}"
                                           class="form-control form-control-sm text-center" style="width:70px;"
                                           data-autosubmit aria-label="{{ __('shop.cart.quantity') }}">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill">{{ __('shop.cart.update') }}</button>
                                </form>

                                <div class="fw-bold text-nowrap" style="min-width:90px;text-align:end;">
                                    {{ number_format($line->total()) }}
                                </div>

                                <form method="POST" action="{{ route('cart.remove', $line->product) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger" aria-label="{{ __('shop.cart.remove') }}">✕</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('cart.clear') }}" class="mt-3">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger rounded-pill px-3">{{ __('shop.cart.clear') }}</button>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">{{ __('shop.cart.summary') }}</h2>

                        {{-- Coupon --}}
                        @if($summary->coupon)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success">🏷 {{ $summary->coupon->code }}</span>
                                <form method="POST" action="{{ route('cart.coupon.remove') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0">{{ __('shop.coupon.remove') }}</button>
                                </form>
                            </div>
                            @if($summary->couponProblem)
                                <div class="small text-danger mb-2">{{ $summary->couponProblem }}</div>
                            @endif
                        @else
                            <form method="POST" action="{{ route('cart.coupon.apply') }}" class="d-flex gap-2 mb-1">
                                @csrf
                                <input type="text" name="code" maxlength="40" required
                                       class="form-control form-control-sm @error('code') is-invalid @enderror"
                                       placeholder="{{ __('shop.coupon.placeholder') }}" value="{{ old('code') }}">
                                <button class="btn btn-sm btn-outline-secondary rounded-pill px-3">{{ __('shop.coupon.apply') }}</button>
                            </form>
                            @error('code') <div class="small text-danger mb-2">{{ $message }}</div> @enderror
                        @endif

                        <hr>
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ __('shop.cart.subtotal') }}</span>
                            <span>{{ number_format($summary->subtotal) }} {{ __('SYP') }}</span>
                        </div>
                        @if($summary->discount > 0)
                            <div class="d-flex justify-content-between mb-1 text-success">
                                <span>{{ __('shop.cart.discount') }}</span>
                                <span>− {{ number_format($summary->discount) }} {{ __('SYP') }}</span>
                            </div>
                        @endif
                        <div class="small text-muted mb-2">{{ __('shop.cart.delivery_note') }}</div>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>{{ __('shop.cart.total') }}</span>
                            <span>{{ number_format($summary->total) }} {{ __('SYP') }}</span>
                        </div>

                        @auth
                            @if(auth()->user()->isMember())
                                @if($summary->canCheckout())
                                    <a href="{{ route('checkout.show') }}" class="btn btn-gold rounded-pill w-100 mt-3">
                                        {{ __('shop.cart.checkout') }}
                                    </a>
                                @else
                                    <button class="btn btn-secondary rounded-pill w-100 mt-3" disabled>{{ __('shop.cart.checkout') }}</button>
                                    <div class="small text-danger mt-2">{{ __('shop.cart.fix_issues') }}</div>
                                @endif
                            @else
                                <div class="alert alert-info small mt-3 mb-0">{{ __('shop.cart.staff_note') }}</div>
                            @endif
                        @else
                            <a href="{{ route('checkout.show') }}" class="btn btn-gold rounded-pill w-100 mt-3">
                                {{ __('shop.cart.login_to_order') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
