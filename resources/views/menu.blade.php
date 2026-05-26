@extends('layouts.app')

@section('title', __('Menu'))

@section('content')

{{-- Page Header --}}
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

    {{-- ── Category Filter Tabs ── --}}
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

    {{-- ── Products Grid ── --}}
    <div class="row g-4" id="productsGrid">
        @forelse($products as $product)
        <div class="col-sm-6 col-lg-4 product-item" data-category="{{ $product->category->slug ?? '' }}">
            <div class="product-card">
                <div class="product-img-wrapper">
                    @if($product->image)
                        {{-- Uploaded image: use the hashed storage path --}}
                        <img src="{{ asset('storage/' . $product->image) }}"
                             alt="{{ $product->name }}" loading="lazy">
                    @else
                        {{-- CSS/SVG branded placeholder — no external file dependency --}}
                        <svg viewBox="0 0 400 300" xmlns="http://www.w3.org/2000/svg"
                             style="width:100%;height:100%;display:block;"
                             aria-label="{{ $product->name }}" role="img">
                            <rect width="400" height="300" fill="#1E3A8A"/>
                            <text x="200" y="128" text-anchor="middle"
                                  font-size="72" fill="#C9A84C" font-family="serif">☕</text>
                            <text x="200" y="172" text-anchor="middle"
                                  font-size="15" fill="#F7F4EB" font-family="sans-serif"
                                  letter-spacing="3">FINGAN</text>
                        </svg>
                    @endif
                    @if($product->is_featured)
                        <span class="product-badge">{{ __('Featured') }}</span>
                    @endif
                </div>
                <div class="product-body">
                    <div class="product-category">{{ $product->category->name ?? '' }}</div>
                    <div class="product-name">{{ $product->name }}</div>
                    <div class="product-desc">{{ $product->description }}</div>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <div class="product-price">{{ number_format($product->price) }} {{ __('SYP') }}</div>
                    </div>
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

@endsection
