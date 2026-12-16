@extends('layouts.app')

@section('title', __('Menu'))

@section('content')

{{-- ══════════════════════════════════════════════════════════
     Page Header
══════════════════════════════════════════════════════════ --}}
<div style="background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));
            padding:4rem 0 3rem;text-align:center;">
    <span class="hero-badge">{{ __('Our Menu') }}</span>
    <h1 style="font-size:clamp(2rem,5vw,3.2rem);font-weight:800;color:var(--fg-cream);
               margin-top:.75rem;margin-bottom:.5rem;">
        {{ __('Our Menu') }}
    </h1>
    <p style="color:rgba(247,244,235,.65);font-size:1rem;max-width:480px;margin:0 auto;">
        {{ app()->getLocale() === 'ar'
            ? 'اكتشف تشكيلتنا الواسعة من مشروبات القهوة والحلويات الأصيلة'
            : 'Discover our wide selection of coffee drinks and authentic sweets' }}
    </p>
</div>

<div class="container py-5">

    {{-- ── Category Filter Tabs ─────────────────────────────────────────────── --}}
    {{-- Logic, slugs, and translations are intentionally untouched.             --}}
    <div class="d-flex flex-wrap gap-2 justify-content-center mb-5" id="categoryTabs">
        <button class="btn btn-brand rounded-pill px-4 active" data-tab-filter="all">
            {{ __('All') }}
        </button>
        @foreach($categories as $cat)
        <button class="btn btn-outline-brand rounded-pill px-4"
                data-tab-filter="{{ $cat->slug }}">
            {{ $cat->icon ?? '' }} {{ $cat->name }}
        </button>
        @endforeach
    </div>

    {{-- ── Products Grid ───────────────────────────────────────────────────── --}}
    <div class="row g-4" id="productsGrid">
        @forelse($products as $product)
        <div class="col-sm-6 col-lg-4 product-item" data-category="{{ $product->category->slug ?? '' }}">
            <div class="product-card h-100">
                <div class="product-img-wrapper">

                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="400" height="300" loading="lazy" decoding="async">

                    {{-- ── Premium diagonal "مميز / Featured" ribbon ── --}}
                    @if($product->is_featured)
                        <div class="product-ribbon" aria-label="{{ __('Featured') }}">
                            {{ __('Featured') }}
                        </div>
                    @endif

                </div>{{-- /.product-img-wrapper --}}

                <div class="product-body">
                    <div class="product-category">{{ $product->category->name ?? '' }}</div>
                    <div class="product-name">{{ $product->name }}</div>
                    <div class="product-desc">{{ $product->description }}</div>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        {{-- Pricing value is intentionally untouched --}}
                        <div class="product-price">{{ number_format($product->price) }} {{ __('SYP') }}</div>

                        @if($product->is_sold_out)
                            <span class="badge bg-secondary rounded-pill">{{ __('shop.menu.sold_out') }}</span>
                        @else
                            <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart>
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="btn btn-gold btn-sm rounded-pill px-3">
                                    🛒 {{ __('shop.menu.add') }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if($product->tracksStock() && ! $product->is_sold_out && $product->stock_quantity <= 5)
                        <div class="small text-danger mt-1">{{ __('shop.menu.only_left', ['count' => $product->stock_quantity]) }}</div>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <div style="font-size:3rem;margin-bottom:1rem;">☕</div>
            <p class="text-muted">{{ __('No records found') }}</p>
        </div>
        @endforelse
    </div>
</div>

@if($assistantEnabled)
    @include('menu.assistant')
@endif

@endsection
