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
<section class="featured-section">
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
                <div class="product-card h-100">
                    <div class="product-img-wrapper">

                        @if($product->image)
                            {{-- ── Uploaded image ── --}}
                            <img src="{{ asset('storage/' . $product->image) }}"
                                 alt="{{ $product->name }}" loading="lazy">
                        @else
                            {{-- ══════════════════════════════════════════════
                                 Context-aware SVG placeholder — reuses the
                                 exact same detection logic as menu.blade.php.
                                 UID prefix 'fh' keeps gradient IDs page-scoped.
                            ══════════════════════════════════════════════ --}}
                            @php
                                $slug  = strtolower($product->category->slug ?? '');
                                $cname = strtolower($product->category->name ?? '');
                                $pname = strtolower($product->name ?? '');
                                $ctx   = "{$slug} {$cname} {$pname}";

                                $isArabic = str_contains($ctx,'arabic') || str_contains($ctx,'traditional')
                                         || str_contains($ctx,'عربي') || str_contains($ctx,'دلة')
                                         || str_contains($ctx,'قهوة عربية') || str_contains($ctx,'قهوه');

                                $isCold  = str_contains($ctx,'cold')  || str_contains($ctx,'frappe')
                                        || str_contains($ctx,'frappé') || str_contains($ctx,'iced')
                                        || str_contains($ctx,'juice')  || str_contains($ctx,'بارد')
                                        || str_contains($ctx,'مثلج')   || str_contains($ctx,'عصير')
                                        || str_contains($ctx,'سموثي');

                                $isSweet = str_contains($ctx,'sweet')   || str_contains($ctx,'maamoul')
                                        || str_contains($ctx,'dessert') || str_contains($ctx,'pastry')
                                        || str_contains($ctx,'حلوى')    || str_contains($ctx,'معمول')
                                        || str_contains($ctx,'كعك')     || str_contains($ctx,'حلويات')
                                        || str_contains($ctx,'بسكويت');

                                if ($isArabic)    { $svgType = 'dallah';  }
                                elseif ($isCold)  { $svgType = 'cold';    }
                                elseif ($isSweet) { $svgType = 'sweet';   }
                                else              { $svgType = 'espresso';}

                                $uid = 'fh' . $product->id;
                            @endphp

                            {{-- ──────────────────────────────────────────────
                                 SVG 1 — Golden Syrian Dallah
                            ────────────────────────────────────────────── --}}
                            @if($svgType === 'dallah')
                            <svg class="product-placeholder" viewBox="0 0 400 300"
                                 xmlns="http://www.w3.org/2000/svg"
                                 aria-label="{{ $product->name }}" role="img">
                                <defs>
                                    <linearGradient id="bg-{{ $uid }}" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%"   stop-color="#0F1E4A"/>
                                        <stop offset="100%" stop-color="#1E3A8A"/>
                                    </linearGradient>
                                    <linearGradient id="dl-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%"   stop-color="#EDD87A"/>
                                        <stop offset="48%"  stop-color="#C9A84C"/>
                                        <stop offset="100%" stop-color="#8A5E20"/>
                                    </linearGradient>
                                    <filter id="glow-{{ $uid }}" x="-20%" y="-20%" width="140%" height="140%">
                                        <feGaussianBlur in="SourceGraphic" stdDeviation="4" result="b"/>
                                        <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
                                    </filter>
                                </defs>
                                <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                                <circle cx="38"  cy="38"  r="2.2" fill="#C9A84C" opacity=".18"/>
                                <circle cx="362" cy="38"  r="2.2" fill="#C9A84C" opacity=".18"/>
                                <circle cx="38"  cy="262" r="2.2" fill="#C9A84C" opacity=".18"/>
                                <circle cx="362" cy="262" r="2.2" fill="#C9A84C" opacity=".18"/>
                                <ellipse cx="200" cy="216" rx="60" ry="11" fill="rgba(0,0,0,.35)"/>
                                <path d="M152 202 Q145 162 152 130 Q160 98 200 93 Q240 98 248 130 Q255 162 248 202 Z"
                                      fill="url(#dl-{{ $uid }})" filter="url(#glow-{{ $uid }})"/>
                                <path d="M156 166 Q200 172 244 166"
                                      fill="none" stroke="#EDD87A" stroke-width="1.8" opacity=".65"/>
                                <path d="M158 180 Q200 186 242 180"
                                      fill="none" stroke="#EDD87A" stroke-width="1" opacity=".4"/>
                                <rect x="191" y="76" width="18" height="20" rx="5"
                                      fill="url(#dl-{{ $uid }})"/>
                                <ellipse cx="200" cy="76" rx="22" ry="9" fill="#EDD87A"/>
                                <ellipse cx="200" cy="72" rx="8"  ry="4" fill="#C9A84C"/>
                                <circle  cx="200" cy="67" r="4.5" fill="#EDD87A"/>
                                <path d="M248 142 Q278 126 276 108 Q274 92 260 102"
                                      fill="none" stroke="url(#dl-{{ $uid }})"
                                      stroke-width="11" stroke-linecap="round"/>
                                <path d="M152 152 Q118 148 115 168 Q112 188 146 190"
                                      fill="none" stroke="url(#dl-{{ $uid }})"
                                      stroke-width="10" stroke-linecap="round"/>
                                <g class="steam-group">
                                    <path class="steam-wisp steam-1"
                                          d="M270 104 Q265 91 270 78 Q275 65 271 52"
                                          fill="none" stroke="#F7F4EB" stroke-width="2.8"
                                          stroke-linecap="round" opacity=".75"/>
                                    <path class="steam-wisp steam-2"
                                          d="M281 98 Q277 85 282 72 Q287 59 283 46"
                                          fill="none" stroke="#F7F4EB" stroke-width="2.2"
                                          stroke-linecap="round" opacity=".55"/>
                                    <path class="steam-wisp steam-3"
                                          d="M260 110 Q255 97 260 84 Q265 71 261 58"
                                          fill="none" stroke="#F7F4EB" stroke-width="1.8"
                                          stroke-linecap="round" opacity=".45"/>
                                </g>
                                <text x="200" y="252" text-anchor="middle" font-size="11"
                                      fill="#C9A84C" font-family="Georgia,serif"
                                      letter-spacing="3.5" opacity=".9">FINGAN</text>
                            </svg>

                            {{-- ──────────────────────────────────────────────
                                 SVG 2 — Icy Cold Drink / Frappé
                            ────────────────────────────────────────────── --}}
                            @elseif($svgType === 'cold')
                            <svg class="product-placeholder" viewBox="0 0 400 300"
                                 xmlns="http://www.w3.org/2000/svg"
                                 aria-label="{{ $product->name }}" role="img">
                                <defs>
                                    <linearGradient id="bg-{{ $uid }}" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%"   stop-color="#0A1840"/>
                                        <stop offset="100%" stop-color="#173070"/>
                                    </linearGradient>
                                    <linearGradient id="liq-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%"   stop-color="#8DCFE8" stop-opacity=".9"/>
                                        <stop offset="100%" stop-color="#2E8CB8" stop-opacity=".9"/>
                                    </linearGradient>
                                    <linearGradient id="gl-{{ $uid }}" x1="0" y1="0" x2="1" y2="0">
                                        <stop offset="0%"   stop-color="rgba(255,255,255,.2)"/>
                                        <stop offset="45%"  stop-color="rgba(255,255,255,.05)"/>
                                        <stop offset="100%" stop-color="rgba(255,255,255,.16)"/>
                                    </linearGradient>
                                </defs>
                                <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                                <ellipse cx="200" cy="160" rx="88" ry="95" fill="#3A9CC4" opacity=".06"/>
                                <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                      fill="url(#liq-{{ $uid }})"/>
                                <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                      fill="url(#gl-{{ $uid }})"/>
                                <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                      fill="none" stroke="rgba(255,255,255,.38)" stroke-width="1.8"/>
                                <ellipse cx="200" cy="82" rx="31" ry="8"
                                         fill="none" stroke="rgba(255,255,255,.52)" stroke-width="2.2"/>
                                <g class="ice-group">
                                    <rect class="ice-cube ice-1" x="178" y="128" width="20" height="20" rx="3.5"
                                          fill="rgba(255,255,255,.32)" stroke="rgba(255,255,255,.62)"
                                          stroke-width="1" transform="rotate(-16,188,138)"/>
                                    <rect class="ice-cube ice-2" x="202" y="112" width="24" height="24" rx="4"
                                          fill="rgba(255,255,255,.26)" stroke="rgba(255,255,255,.55)"
                                          stroke-width="1" transform="rotate(11,214,124)"/>
                                    <rect class="ice-cube ice-3" x="179" y="162" width="17" height="17" rx="3"
                                          fill="rgba(255,255,255,.30)" stroke="rgba(255,255,255,.58)"
                                          stroke-width="1" transform="rotate(22,187,170)"/>
                                    <rect class="ice-cube ice-4" x="204" y="158" width="15" height="15" rx="3"
                                          fill="rgba(255,255,255,.24)" stroke="rgba(255,255,255,.50)"
                                          stroke-width="1" transform="rotate(-9,211,165)"/>
                                </g>
                                <rect x="220" y="52" width="5.5" height="135" rx="2.8"
                                      fill="#C9A84C" opacity=".9"/>
                                <circle cx="172" cy="138" r="2.2" fill="rgba(255,255,255,.42)"/>
                                <circle cx="169" cy="162" r="1.6" fill="rgba(255,255,255,.32)"/>
                                <circle cx="230" cy="118" r="2"   fill="rgba(255,255,255,.38)"/>
                                <circle cx="228" cy="152" r="1.6" fill="rgba(255,255,255,.28)"/>
                                <ellipse cx="200" cy="238" rx="28" ry="6" fill="rgba(0,0,0,.28)"/>
                                <text x="200" y="268" text-anchor="middle" font-size="11"
                                      fill="#C9A84C" font-family="Georgia,serif"
                                      letter-spacing="3.5" opacity=".9">FINGAN</text>
                            </svg>

                            {{-- ──────────────────────────────────────────────
                                 SVG 3 — Maamoul / Middle-Eastern pastry
                            ────────────────────────────────────────────── --}}
                            @elseif($svgType === 'sweet')
                            <svg class="product-placeholder" viewBox="0 0 400 300"
                                 xmlns="http://www.w3.org/2000/svg"
                                 aria-label="{{ $product->name }}" role="img">
                                <defs>
                                    <linearGradient id="bg-{{ $uid }}" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%"   stop-color="#0F1E4A"/>
                                        <stop offset="100%" stop-color="#1E3A8A"/>
                                    </linearGradient>
                                    <linearGradient id="ps-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%"   stop-color="#EDD87A"/>
                                        <stop offset="52%"  stop-color="#C9A84C"/>
                                        <stop offset="100%" stop-color="#8A5E20"/>
                                    </linearGradient>
                                    <radialGradient id="sheen-{{ $uid }}" cx="38%" cy="32%" r="60%">
                                        <stop offset="0%"   stop-color="#FFF3C4" stop-opacity=".55"/>
                                        <stop offset="100%" stop-color="#C9A84C" stop-opacity="0"/>
                                    </radialGradient>
                                </defs>
                                <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                                <ellipse cx="200" cy="228" rx="76" ry="11" fill="rgba(0,0,0,.32)"/>
                                <ellipse cx="200" cy="222" rx="74" ry="13" fill="#C9A84C" opacity=".18"/>
                                <ellipse cx="200" cy="222" rx="74" ry="13" fill="none"
                                         stroke="#C9A84C" stroke-width="1.4" opacity=".45"/>
                                <ellipse cx="200" cy="175" rx="56" ry="50" fill="url(#ps-{{ $uid }})"/>
                                <ellipse cx="200" cy="175" rx="56" ry="50" fill="url(#sheen-{{ $uid }})"/>
                                <circle cx="200" cy="164" r="24" fill="none"
                                        stroke="#8A5E20" stroke-width="1.8" opacity=".6"/>
                                <circle cx="200" cy="164" r="14" fill="none"
                                        stroke="#8A5E20" stroke-width="1.2" opacity=".5"/>
                                @for ($i = 0; $i < 8; $i++)
                                    @php
                                        $rad = deg2rad($i * 45);
                                        $x2  = round(200 + 24 * cos($rad), 2);
                                        $y2  = round(164 + 24 * sin($rad), 2);
                                    @endphp
                                    <line x1="200" y1="164" x2="{{ $x2 }}" y2="{{ $y2 }}"
                                          stroke="#8A5E20" stroke-width="1.2" opacity=".42"/>
                                @endfor
                                <circle cx="184" cy="150" r="2.2" fill="#FFF" opacity=".58"/>
                                <circle cx="217" cy="146" r="2"   fill="#FFF" opacity=".48"/>
                                <circle cx="200" cy="146" r="2.6" fill="#FFF" opacity=".68"/>
                                <ellipse cx="136" cy="212" rx="26" ry="22"
                                         fill="url(#ps-{{ $uid }})" opacity=".72"/>
                                <ellipse cx="264" cy="214" rx="24" ry="20"
                                         fill="url(#ps-{{ $uid }})" opacity=".68"/>
                                <text x="200" y="258" text-anchor="middle" font-size="11"
                                      fill="#C9A84C" font-family="Georgia,serif"
                                      letter-spacing="3.5" opacity=".9">FINGAN</text>
                            </svg>

                            {{-- ──────────────────────────────────────────────
                                 SVG 4 — Porcelain Espresso Cup (default)
                            ────────────────────────────────────────────── --}}
                            @else
                            <svg class="product-placeholder" viewBox="0 0 400 300"
                                 xmlns="http://www.w3.org/2000/svg"
                                 aria-label="{{ $product->name }}" role="img">
                                <defs>
                                    <linearGradient id="bg-{{ $uid }}" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%"   stop-color="#0F1E4A"/>
                                        <stop offset="100%" stop-color="#1E3A8A"/>
                                    </linearGradient>
                                    <linearGradient id="cup-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%"   stop-color="#F5F0E8"/>
                                        <stop offset="100%" stop-color="#DDD5BF"/>
                                    </linearGradient>
                                    <linearGradient id="cof-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%"   stop-color="#C9A84C" stop-opacity=".92"/>
                                        <stop offset="30%"  stop-color="#8B5A2B"/>
                                        <stop offset="100%" stop-color="#2A0E04"/>
                                    </linearGradient>
                                </defs>
                                <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                                <ellipse cx="200" cy="232" rx="74" ry="11" fill="rgba(0,0,0,.32)"/>
                                <ellipse cx="200" cy="226" rx="72" ry="13" fill="url(#cup-{{ $uid }})"/>
                                <ellipse cx="200" cy="224" rx="72" ry="13" fill="url(#cup-{{ $uid }})"/>
                                <ellipse cx="200" cy="222" rx="52" ry="9"  fill="#E4DCCC"/>
                                <path d="M167 150 L173 220 Q200 232 227 220 L233 150
                                         Q218 143 200 141 Q182 143 167 150 Z"
                                      fill="url(#cup-{{ $uid }})"/>
                                <path d="M169 158 L173 214 Q200 226 227 214 L231 158
                                         Q216 166 200 164 Q184 166 169 158 Z"
                                      fill="url(#cof-{{ $uid }})"/>
                                <ellipse cx="200" cy="158" rx="31" ry="8.5" fill="#C9A84C" opacity=".87"/>
                                <ellipse cx="200" cy="158" rx="31" ry="8.5" fill="none"
                                         stroke="#EDD87A" stroke-width="1" opacity=".55"/>
                                <path d="M183 157 Q192 151 200 158 Q208 165 217 157"
                                      fill="none" stroke="#EDD87A" stroke-width="1.8"
                                      opacity=".85" stroke-linecap="round"/>
                                <ellipse cx="200" cy="150" rx="33" ry="9.5" fill="url(#cup-{{ $uid }})"/>
                                <path d="M233 164 Q255 160 255 183 Q255 205 231 200"
                                      fill="none" stroke="url(#cup-{{ $uid }})"
                                      stroke-width="13" stroke-linecap="round"/>
                                <path d="M233 164 Q255 160 255 183 Q255 205 231 200"
                                      fill="none" stroke="#E8E0CF"
                                      stroke-width="7" stroke-linecap="round"/>
                                <g class="steam-group">
                                    <path class="steam-wisp steam-1"
                                          d="M188 143 Q184 131 188 119 Q192 107 188 95"
                                          fill="none" stroke="#F7F4EB" stroke-width="2.8"
                                          stroke-linecap="round" opacity=".75"/>
                                    <path class="steam-wisp steam-2"
                                          d="M200 141 Q196 129 200 117 Q204 105 200 93"
                                          fill="none" stroke="#F7F4EB" stroke-width="2.4"
                                          stroke-linecap="round" opacity=".62"/>
                                    <path class="steam-wisp steam-3"
                                          d="M212 143 Q208 131 212 119 Q216 107 212 95"
                                          fill="none" stroke="#F7F4EB" stroke-width="2"
                                          stroke-linecap="round" opacity=".5"/>
                                </g>
                                <text x="200" y="258" text-anchor="middle" font-size="11"
                                      fill="#C9A84C" font-family="Georgia,serif"
                                      letter-spacing="3.5" opacity=".9">FINGAN</text>
                            </svg>
                            @endif
                        @endif

                        {{-- Premium diagonal ribbon — always shown; all items in $featured are featured --}}
                        <div class="product-ribbon" aria-label="{{ __('Featured') }}">
                            {{ __('Featured') }}
                        </div>

                    </div>{{-- /.product-img-wrapper --}}

                    <div class="product-body">
                        <div class="product-category">{{ $product->category->name ?? '' }}</div>
                        <div class="product-name">{{ $product->name }}</div>
                        <div class="product-desc">{{ $product->description }}</div>
                        {{-- Pricing value intentionally untouched --}}
                        <div class="product-price">{{ number_format($product->price) }} {{ __('SYP') }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- ── "Discover More" premium CTA ── --}}
        <div class="text-center mt-5">
            <a href="{{ route('menu') }}" class="btn-discover">
                {{ __('Discover More') }}
                {{-- Arrow icon — flipped via CSS for RTL; slides forward on hover --}}
                <svg class="btn-discover-icon" width="18" height="18" viewBox="0 0 18 18"
                     fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M3 9h12M11 4.5l4.5 4.5L11 13.5"
                          stroke="currentColor" stroke-width="1.8"
                          stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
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
