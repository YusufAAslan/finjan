@extends('layouts.app')

@section('title', __('cup.title'))
@section('meta_description', __('cup.subtitle'))

@section('content')
<section class="cup-hero">
    <div class="container text-center">
        <x-cup-secret-icon />
        <h1 class="text-gold mt-3">{{ __('cup.title') }}</h1>
        <p class="lead mb-0">{{ __('cup.subtitle') }}</p>
    </div>
</section>

<section class="container py-5">
    <div class="cup-card">
        @if($reading)
            <div class="cup-result animate-fadeup" id="cup-result"
                 data-brand="{{ __('Finjan') }}" data-label="{{ __('cup.title') }}" data-note="{{ __('cup.fun_only') }}">
                <div class="small fw-bold text-blue">{{ $isTodays ? __('cup.today') : __('cup.title') }}</div>
                <h2 class="my-2" data-cup-title>{{ $reading->title }}</h2>
                <p class="cup-text" data-cup-text>{{ $reading->reading }}</p>

                @if($reading->product?->is_active && ! $reading->product->is_sold_out)
                    <div class="cup-suggestion">
                        <img src="{{ $reading->product->image_url }}" alt="" width="56" height="56">
                        <div class="cup-suggestion-name">
                            <small>{{ __('cup.suggestion') }}</small>
                            <div class="fw-bold">{{ $reading->product->name }}</div>
                        </div>
                        <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $reading->product->id }}">
                            <button type="submit" class="btn btn-gold btn-sm rounded-pill px-3 text-nowrap">🛒 {{ __('shop.menu.add') }}</button>
                        </form>
                    </div>
                @endif

                <button type="button" class="btn btn-brand rounded-pill px-4" data-cup-share>{{ __('cup.share') }}</button>
                @if($isTodays)
                    <p class="small text-muted mt-3 mb-0">{{ __('cup.tomorrow') }}</p>
                @endif
            </div>
        @endif

        @if($reading && ! $isTodays)
            <hr class="my-4">
        @endif

        @if($isTodays)
            {{-- One reading a day: the form comes back tomorrow. --}}
        @elseif($resting)
            <p class="mb-0 fw-bold">{{ __('cup.resting') }}</p>
        @elseif(! auth()->check())
            <p>{{ __('cup.join_text') }}</p>
            <a href="{{ route('register') }}" class="btn btn-gold rounded-pill px-4">{{ __('cup.join') }}</a>
            <a href="{{ route('login') }}" class="btn btn-outline-brand rounded-pill px-4">{{ __('Login') }}</a>
        @elseif(! auth()->user()->isMember())
            <p class="mb-0">{{ __('cup.members_only') }}</p>
        @elseif(! auth()->user()->hasVerifiedEmail())
            <p>{{ __('cup.verify_text') }}</p>
            <a href="{{ route('verification.notice') }}" class="btn btn-gold rounded-pill px-4">{{ __('cup.verify') }}</a>
        @else
            <form id="cup-form" action="{{ route('cup-reading.store') }}"
                  data-waiting="{{ json_encode(__('cup.waiting')) }}"
                  data-change="{{ __('cup.change') }}"
                  data-bad-photo="{{ __('cup.bad_photo') }}"
                  data-too-many="{{ __('cup.too_many') }}"
                  data-expired="{{ __('cup.expired') }}"
                  data-error="{{ __('cup.error') }}">
                @csrf
                <div class="cup-stage">
                    <x-cup-secret-icon />
                    <img alt="" hidden data-cup-preview>
                </div>
                <p class="cup-status" role="status" data-cup-status>{{ __('cup.how') }}</p>
                <input type="file" id="cup-photo" accept="image/*" class="visually-hidden" aria-describedby="cup-privacy">
                <div class="cup-actions">
                    <label for="cup-photo" class="btn btn-outline-brand rounded-pill px-4">📷 <span data-cup-choose>{{ __('cup.choose') }}</span></label>
                    <button type="submit" class="btn btn-gold rounded-pill px-4" disabled>{{ __('cup.reveal') }} ✨</button>
                </div>
                <p class="small text-muted mt-3 mb-0" id="cup-privacy">{{ __('cup.privacy') }}</p>
            </form>
        @endif
    </div>
    <p class="text-center small text-muted mt-3 mb-0">☕ {{ __('cup.fun_only') }}</p>
</section>
@endsection
