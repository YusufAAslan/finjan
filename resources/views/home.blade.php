@extends('layouts.app')

@section('title', __('Home'))

@section('content')

{{-- ════════════════════════════════════════════════════════════════
     Hero Carousel Section
════════════════════════════════════════════════════════════════ --}}
<section class="hero-carousel-section" aria-label="{{ app()->getLocale() === 'ar' ? 'معرض الشرائح الرئيسي' : 'Main Hero Carousel' }}">

    {{-- Faint oriental geometric pattern persisted behind all slides --}}
    <div class="hero-geo-pattern" aria-hidden="true"></div>

    <div id="heroCarousel"
         class="carousel slide h-100"
         data-bs-ride="carousel"
         data-bs-interval="5500"
         data-bs-touch="true">

        {{-- ── Dot Indicators ─────────────────────────────────────── --}}
        <div class="carousel-indicators hero-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0"
                    class="active" aria-current="true"
                    aria-label="{{ app()->getLocale() === 'ar' ? 'الشريحة الأولى' : 'Slide 1' }}"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"
                    aria-label="{{ app()->getLocale() === 'ar' ? 'الشريحة الثانية' : 'Slide 2' }}"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"
                    aria-label="{{ app()->getLocale() === 'ar' ? 'الشريحة الثالثة' : 'Slide 3' }}"></button>
        </div>

        <div class="carousel-inner h-100">

            {{-- ══════════════════════════════════════════════════════
                 SLIDE 1 — Traditional Syrian Arabic Coffee
                 Scene: glass pot, scattered cardamom pods, warm glow
            ══════════════════════════════════════════════════════ --}}
            <div class="carousel-item active hero-slide">
                <div class="hero-slide-bg"
                     style="background-image:url('https://images.unsplash.com/photo-1578374173705-969cbe6f2d6b?w=1920&q=80&auto=format&fit=crop');"
                     role="img"
                     aria-label="{{ app()->getLocale() === 'ar' ? 'قهوة عربية سورية تقليدية مع كاردمون' : 'Traditional Syrian Arabic coffee with cardamom pods' }}">
                </div>
                <div class="hero-slide-overlay"></div>
                <div class="container h-100">
                    <div class="row h-100 align-items-center">
                        <div class="col-lg-7 col-xl-6">
                            <div class="hero-content-box slide-animate">
                                <span class="hero-badge mb-3">
                                    ✨ {{ app()->getLocale() === 'ar' ? 'القهوة السورية الأصيلة' : 'Authentic Syrian Coffee' }}
                                </span>
                                <h1 class="hero-tagline">{{ __('hero.tagline') }}</h1>
                                <p class="hero-subtitle">{{ __('hero.subtitle') }}</p>
                                <div class="d-flex flex-wrap gap-3 mb-4">
                                    <a href="{{ route('menu') }}"
                                       class="btn btn-gold btn-lg rounded-pill px-5">
                                        {{ __('hero.cta_primary') }}
                                    </a>
                                    <a href="{{ route('register') }}"
                                       class="btn btn-outline-cream btn-lg rounded-pill px-5">
                                        {{ __('hero.cta_secondary') }}
                                    </a>
                                </div>
                                <div class="hero-stats d-flex gap-4 pt-3">
                                    <div>
                                        <div class="hero-stat-num">+5000</div>
                                        <div class="hero-stat-lbl">
                                            {{ app()->getLocale() === 'ar' ? 'عضو سعيد' : 'Happy Members' }}
                                        </div>
                                    </div>
                                    <div class="hero-stat-div"></div>
                                    <div>
                                        <div class="hero-stat-num">+30</div>
                                        <div class="hero-stat-lbl">
                                            {{ app()->getLocale() === 'ar' ? 'نكهة أصيلة' : 'Authentic Flavors' }}
                                        </div>
                                    </div>
                                    <div class="hero-stat-div"></div>
                                    <div>
                                        <div class="hero-stat-num">4.9 ★</div>
                                        <div class="hero-stat-lbl">
                                            {{ app()->getLocale() === 'ar' ? 'تقييم العملاء' : 'Customer Rating' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════
                 SLIDE 2 — Modern Espresso Machine Experience
                 Scene: espresso shot pulling into a Fingan-branded cup
            ══════════════════════════════════════════════════════ --}}
            <div class="carousel-item hero-slide">
                <div class="hero-slide-bg"
                     style="background-image:url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=1920&q=80&auto=format&fit=crop');"
                     role="img"
                     aria-label="{{ app()->getLocale() === 'ar' ? 'ماكينة إسبريسو عصرية تسحب شوطاً مثالياً' : 'Modern espresso machine pulling a perfect shot' }}">
                </div>
                <div class="hero-slide-overlay hero-slide-overlay--mid"></div>
                <div class="container h-100">
                    <div class="row h-100 align-items-center">
                        <div class="col-lg-7 col-xl-6">
                            <div class="hero-content-box slide-animate">
                                <span class="hero-badge mb-3">
                                    ☕ {{ app()->getLocale() === 'ar' ? 'تجربة القهوة الفاخرة' : 'Premium Coffee Experience' }}
                                </span>
                                <h1 class="hero-tagline">{{ __('hero.slide2.tagline') }}</h1>
                                <p class="hero-subtitle">{{ __('hero.slide2.subtitle') }}</p>
                                <div class="d-flex flex-wrap gap-3">
                                    <a href="{{ route('menu') }}"
                                       class="btn btn-gold btn-lg rounded-pill px-5">
                                        {{ __('hero.slide2.cta') }}
                                    </a>
                                    <a href="{{ route('membership') }}"
                                       class="btn btn-outline-cream btn-lg rounded-pill px-5">
                                        {{ __('Coffee Club') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════
                 SLIDE 3 — Traditional Syrian Sweets & Coffee
                 Scene: Maamoul & assorted sweets served with coffee
            ══════════════════════════════════════════════════════ --}}
            <div class="carousel-item hero-slide">
                <div class="hero-slide-bg"
                     style="background-image:url('https://images.unsplash.com/photo-1571066811602-716837d681de?w=1920&q=80&auto=format&fit=crop');"
                     role="img"
                     aria-label="{{ app()->getLocale() === 'ar' ? 'حلويات سورية تقليدية مع فنجان قهوة' : 'Traditional Syrian sweets served with coffee' }}">
                </div>
                <div class="hero-slide-overlay hero-slide-overlay--warm"></div>
                <div class="container h-100">
                    <div class="row h-100 align-items-center">
                        <div class="col-lg-7 col-xl-6">
                            <div class="hero-content-box slide-animate">
                                <span class="hero-badge mb-3">
                                    🍪 {{ app()->getLocale() === 'ar' ? 'الحلويات السورية الأصيلة' : 'Traditional Syrian Sweets' }}
                                </span>
                                <h1 class="hero-tagline">{{ __('hero.slide3.tagline') }}</h1>
                                <p class="hero-subtitle">{{ __('hero.slide3.subtitle') }}</p>
                                <div class="d-flex flex-wrap gap-3">
                                    <a href="{{ route('membership') }}"
                                       class="btn btn-gold btn-lg rounded-pill px-5">
                                        {{ __('hero.slide3.cta') }}
                                    </a>
                                    <a href="{{ route('menu') }}"
                                       class="btn btn-outline-cream btn-lg rounded-pill px-5">
                                        {{ __('hero.cta_primary') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>{{-- /.carousel-inner --}}

        {{-- ── Prev Control ────────────────────────────────────────── --}}
        <button class="carousel-control-prev hero-nav-btn" type="button"
                data-bs-target="#heroCarousel" data-bs-slide="prev"
                aria-label="{{ app()->getLocale() === 'ar' ? 'السابق' : 'Previous slide' }}">
            <span class="hero-nav-icon" aria-hidden="true">
                <svg width="52" height="52" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="26" cy="26" r="25" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M29 18l-8 8 8 8" stroke="currentColor" stroke-width="2.2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
        </button>

        {{-- ── Next Control ────────────────────────────────────────── --}}
        <button class="carousel-control-next hero-nav-btn" type="button"
                data-bs-target="#heroCarousel" data-bs-slide="next"
                aria-label="{{ app()->getLocale() === 'ar' ? 'التالي' : 'Next slide' }}">
            <span class="hero-nav-icon" aria-hidden="true">
                <svg width="52" height="52" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="26" cy="26" r="25" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M23 18l8 8-8 8" stroke="currentColor" stroke-width="2.2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
        </button>

    </div>{{-- /#heroCarousel --}}
</section>

@push('scripts')
<script>
(function () {
    'use strict';
    const carousel = document.getElementById('heroCarousel');
    if (!carousel) return;

    // Re-trigger slide-in animation on every newly active slide
    carousel.addEventListener('slide.bs.carousel', function (e) {
        const incoming = carousel.querySelectorAll('.carousel-item')[e.to];
        const box = incoming ? incoming.querySelector('.hero-content-box') : null;
        if (!box) return;
        box.classList.remove('slide-animate');
        // Force reflow so the class removal is registered before re-adding
        void box.offsetWidth;
        box.classList.add('slide-animate');
    });
})();
</script>
@endpush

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
