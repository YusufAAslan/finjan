@extends('layouts.app')

@section('title', __('Home'))

@section('content')

{{-- ════════════════════════════════════════════════════════════════
     Hero Section
════════════════════════════════════════════════════════════════ --}}
<section class="hero-section">
    <div class="hero-coffee-icon">☕</div>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 hero-content animate-fadeup">
                <span class="hero-badge">✨ {{ app()->getLocale() === 'ar' ? 'القهوة السورية الأصيلة' : 'Authentic Syrian Coffee' }}</span>
                <h1 class="hero-tagline">{{ __('hero.tagline') }}</h1>
                <p class="hero-subtitle">{{ __('hero.subtitle') }}</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('menu') }}" class="btn btn-gold btn-lg rounded-pill px-5">
                        {{ __('hero.cta_primary') }}
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-outline-brand btn-lg rounded-pill px-5"
                       style="border-color:var(--fg-cream);color:var(--fg-cream);">
                        {{ __('hero.cta_secondary') }}
                    </a>
                </div>

                <div class="d-flex gap-4 mt-5">
                    <div>
                        <div style="font-size:1.5rem;font-weight:800;color:var(--fg-gold);">+5000</div>
                        <div style="font-size:.78rem;color:rgba(247,244,235,.6);">
                            {{ app()->getLocale() === 'ar' ? 'عضو سعيد' : 'Happy Members' }}
                        </div>
                    </div>
                    <div style="width:1px;background:rgba(247,244,235,.15);"></div>
                    <div>
                        <div style="font-size:1.5rem;font-weight:800;color:var(--fg-gold);">+30</div>
                        <div style="font-size:.78rem;color:rgba(247,244,235,.6);">
                            {{ app()->getLocale() === 'ar' ? 'نكهة أصيلة' : 'Authentic Flavors' }}
                        </div>
                    </div>
                    <div style="width:1px;background:rgba(247,244,235,.15);"></div>
                    <div>
                        <div style="font-size:1.5rem;font-weight:800;color:var(--fg-gold);">4.9 ★</div>
                        <div style="font-size:.78rem;color:rgba(247,244,235,.6);">
                            {{ app()->getLocale() === 'ar' ? 'تقييم العملاء' : 'Customer Rating' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════════════════════════════
     About / Brand Story
════════════════════════════════════════════════════════════════ --}}
<section class="py-6" style="padding-top:5rem;padding-bottom:5rem;">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div style="background:linear-gradient(135deg,var(--fg-blue),#2B4FBE);
                            border-radius:1.5rem;height:380px;display:flex;
                            align-items:center;justify-content:center;
                            font-size:10rem;box-shadow:var(--fg-shadow-lg);">
                    ☕
                </div>
            </div>
            <div class="col-lg-6 offset-lg-1">
                <span class="hero-badge d-inline-flex mb-3">
                    {{ app()->getLocale() === 'ar' ? 'من نحن' : 'Who We Are' }}
                </span>
                <h2 class="section-title">{{ __('about.title') }}</h2>
                <p class="section-subtitle mt-3">{{ __('about.text') }}</p>
                <a href="{{ route('membership') }}" class="btn btn-brand mt-4 rounded-pill px-5">
                    {{ __('Join the Club') }}
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════════════════════════════
     Featured Products
════════════════════════════════════════════════════════════════ --}}
@if($featured->count())
<section style="background:#fff;padding:5rem 0;">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title mx-auto">{{ __('Featured Products') }}</h2>
            <p class="section-subtitle mx-auto mt-3">
                {{ app()->getLocale() === 'ar'
                    ? 'تشكيلة مختارة من أفضل مشروباتنا وحلوياتنا الأصيلة'
                    : 'A handpicked selection of our finest drinks and authentic sweets' }}
            </p>
        </div>
        <div class="row g-4">
            @foreach($featured as $product)
            <div class="col-sm-6 col-lg-3">
                <div class="product-card">
                    <div class="product-img-wrapper">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                        <span class="product-badge">{{ __('Featured') }}</span>
                    </div>
                    <div class="product-body">
                        <div class="product-category">{{ $product->category->name ?? '' }}</div>
                        <div class="product-name">{{ $product->name }}</div>
                        <div class="product-desc">{{ $product->description }}</div>
                        <div class="product-price">{{ number_format($product->price) }} {{ __('SYP') }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('menu') }}" class="btn btn-brand rounded-pill px-6" style="padding-inline:2.5rem;">
                {{ __('Discover More') }}
            </a>
        </div>
    </div>
</section>
@endif

{{-- ════════════════════════════════════════════════════════════════
     Coffee Club CTA
════════════════════════════════════════════════════════════════ --}}
<section style="background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));padding:5.5rem 0;position:relative;overflow:hidden;">
    <div style="position:absolute;inset:0;font-size:22rem;opacity:.04;display:flex;align-items:center;
                justify-content:center;pointer-events:none;line-height:1;">☕</div>
    <div class="container text-center" style="position:relative;z-index:2;">
        <span class="hero-badge mb-3">{{ __('Coffee Club') }}</span>
        <h2 style="font-size:clamp(1.8rem,4vw,3rem);font-weight:800;color:var(--fg-cream);margin-bottom:1rem;">
            {{ __('club.title') }}
        </h2>
        <p style="font-size:1.1rem;color:rgba(247,244,235,.7);max-width:560px;margin:0 auto 2.5rem;line-height:1.8;">
            {{ __('club.subtitle') }}
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            @guest
            <a href="{{ route('register') }}" class="btn btn-gold btn-lg rounded-pill px-5">
                {{ __('Join Now') }}
            </a>
            <a href="{{ route('membership') }}" class="btn btn-outline-light btn-lg rounded-pill px-5">
                {{ __('Discover More') }}
            </a>
            @else
            <a href="{{ route('member.dashboard') }}" class="btn btn-gold btn-lg rounded-pill px-5">
                {{ __('Dashboard') }}
            </a>
            @endguest
        </div>
    </div>
</section>

@endsection
