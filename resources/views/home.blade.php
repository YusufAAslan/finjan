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
         data-bs-interval="7000"
         data-bs-pause="false"
         data-bs-touch="true"
         style="--hero-interval: 7000ms;">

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
                <x-hero-image priority
                    src="https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=1920&q=80&auto=format&fit=crop"
                    mobile="https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=828&h=1472&q=75&auto=format&fit=crop"
                    :alt="app()->getLocale() === 'ar' ? 'تحضير القهوة المختصة في مقهى فنجان' : 'Specialty coffee being brewed at Finjan'" />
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
                <x-hero-image
                    src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=1920&q=80&auto=format&fit=crop"
                    mobile="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=828&h=1472&q=75&auto=format&fit=crop"
                    :alt="app()->getLocale() === 'ar' ? 'ماكينة إسبريسو عصرية تسحب شوطاً مثالياً' : 'Modern espresso machine pulling a perfect shot'" />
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
                <x-hero-image mirror-rtl
                    :src="asset('images/hero/sweets.webp')"
                    :mobile="asset('images/hero/sweets-m.webp')"
                    :alt="app()->getLocale() === 'ar' ? 'حلويات سورية تقليدية مع فنجان قهوة' : 'Traditional Syrian sweets served with coffee'" />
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
     About / Brand Story — "قصة فنجان"
════════════════════════════════════════════════════════════════ --}}
<section class="story-section">
    <div class="container">
        {{-- story-row: hover on this triggers the SVG micro-depth warp via CSS --}}
        <div class="row align-items-center g-5 story-row">

            {{-- ── Visual canvas column ── --}}
            <div class="col-lg-5">
                <div class="story-canvas-wrapper">
                    {{-- ══════════════════════════════════════════════════════════
                         Inline SVG: premium oriental coffee workspace.
                         Layers (back → front):
                           1. Deep navy background gradient
                           2. Arabesque geometric watermark (story-geo-mask) @ 4%
                           3. Radial gold ambient glow
                           4. Corner L-bracket ornaments
                           5. Damascene jasmine branch, animated leaves & blossoms
                           6. Syrian Dallah with decorative bands + lid detail
                           7. Animated story-steam wisps from spout tip
                           8. Small espresso finjan (narrative: pot → cup)
                           9. Atmospheric scattered gold dots
                    ══════════════════════════════════════════════════════════ --}}
                    <svg class="story-canvas-svg" viewBox="0 0 480 420"
                         xmlns="http://www.w3.org/2000/svg"
                         aria-hidden="true" role="presentation">
                        <defs>
                            <!-- Deep navy background gradient -->
                            <linearGradient id="story-bg" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%"   stop-color="#090F2A"/>
                                <stop offset="55%"  stop-color="#0F1E4A"/>
                                <stop offset="100%" stop-color="#162460"/>
                            </linearGradient>
                            <!-- Dallah metallic gold gradient -->
                            <linearGradient id="story-dl" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%"   stop-color="#EDD87A"/>
                                <stop offset="46%"  stop-color="#C9A84C"/>
                                <stop offset="100%" stop-color="#8A5E20"/>
                            </linearGradient>
                            <!-- Soft inner highlight for dallah surface -->
                            <linearGradient id="story-dl-shine" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%"   stop-color="rgba(255,243,168,0.22)"/>
                                <stop offset="50%"  stop-color="rgba(255,243,168,0.05)"/>
                                <stop offset="100%" stop-color="rgba(255,243,168,0)"/>
                            </linearGradient>
                            <!-- Dallah ambient glow filter -->
                            <filter id="story-glow" x="-30%" y="-30%" width="160%" height="160%">
                                <feGaussianBlur in="SourceGraphic" stdDeviation="7" result="b"/>
                                <feMerge>
                                    <feMergeNode in="b"/>
                                    <feMergeNode in="SourceGraphic"/>
                                </feMerge>
                            </filter>
                            <!-- Ambient radial glow behind the Dallah -->
                            <radialGradient id="story-halo" cx="50%" cy="46%" r="42%">
                                <stop offset="0%"   stop-color="#C9A84C" stop-opacity="0.11"/>
                                <stop offset="100%" stop-color="#C9A84C" stop-opacity="0"/>
                            </radialGradient>
                            <!-- Geometric arabesque watermark — namespaced id="story-geo-mask" -->
                            <pattern id="story-geo-mask" x="0" y="0" width="60" height="60"
                                     patternUnits="userSpaceOnUse">
                                <g fill="#C9A84C" fill-opacity="0.04">
                                    <path d="M30 2 L36 13 H49 L40 20 L44 32 L30 26
                                             L16 32 L20 20 L11 13 H24 Z"/>
                                    <circle cx="30" cy="30" r="3" fill-opacity="0.03"/>
                                </g>
                            </pattern>
                        </defs>

                        <!-- ① Background -->
                        <rect width="480" height="420" fill="url(#story-bg)"/>

                        <!-- ② Arabesque geometric watermark at 4% opacity -->
                        <rect width="480" height="420" fill="url(#story-geo-mask)"/>

                        <!-- ③ Radial gold halo behind Dallah -->
                        <ellipse cx="240" cy="195" rx="175" ry="155" fill="url(#story-halo)"/>

                        <!-- ④ Corner L-bracket ornaments — architectural precision frame -->
                        <path d="M18 18 H44 M18 18 V44" stroke="#C9A84C" stroke-width="1.4" opacity=".28" fill="none"/>
                        <path d="M462 18 H436 M462 18 V44" stroke="#C9A84C" stroke-width="1.4" opacity=".28" fill="none"/>
                        <path d="M18 402 H44 M18 402 V376" stroke="#C9A84C" stroke-width="1.4" opacity=".28" fill="none"/>
                        <path d="M462 402 H436 M462 402 V376" stroke="#C9A84C" stroke-width="1.4" opacity=".28" fill="none"/>
                        <!-- Corner accent dots -->
                        <circle cx="18"  cy="18"  r="2.5" fill="#C9A84C" opacity=".22"/>
                        <circle cx="462" cy="18"  r="2.5" fill="#C9A84C" opacity=".22"/>
                        <circle cx="18"  cy="402" r="2.5" fill="#C9A84C" opacity=".22"/>
                        <circle cx="462" cy="402" r="2.5" fill="#C9A84C" opacity=".22"/>

                        <!-- ⑤ Damascene Jasmine — الياسمين الدمشقي -->
                        <!-- Main branch arching from lower-left -->
                        <path d="M50 385 Q72 360 98 348 Q124 336 148 340 Q172 344 178 360"
                              fill="none" stroke="#3D6B41" stroke-width="2.2" opacity=".65"
                              stroke-linecap="round"/>
                        <!-- Animated leaves (drift via CSS leafDrift keyframes) -->
                        <path class="jasmine-leaf leaf-1"
                              d="M92 350 Q98 334 114 332 Q109 345 92 350 Z"
                              fill="#3D6B41" opacity=".55"/>
                        <path class="jasmine-leaf leaf-2"
                              d="M130 340 Q138 324 153 323 Q146 337 130 340 Z"
                              fill="#3D6B41" opacity=".52"/>
                        <path class="jasmine-leaf leaf-3"
                              d="M108 355 Q101 341 108 330 Q117 342 108 355 Z"
                              fill="#3D6B41" opacity=".48"/>
                        <path class="jasmine-leaf leaf-4"
                              d="M154 350 Q162 337 175 338 Q167 350 154 350 Z"
                              fill="#3D6B41" opacity=".44"/>
                        <!-- Jasmine blossom 1 — left -->
                        <g class="jasmine-flower" transform="translate(60,374)">
                            <ellipse cx="0" cy="-9" rx="4.5" ry="12" fill="none"
                                     stroke="rgba(247,244,235,.68)" stroke-width="1.1" transform="rotate(0)"/>
                            <ellipse cx="0" cy="-9" rx="4.5" ry="12" fill="none"
                                     stroke="rgba(247,244,235,.68)" stroke-width="1.1" transform="rotate(72)"/>
                            <ellipse cx="0" cy="-9" rx="4.5" ry="12" fill="none"
                                     stroke="rgba(247,244,235,.68)" stroke-width="1.1" transform="rotate(144)"/>
                            <ellipse cx="0" cy="-9" rx="4.5" ry="12" fill="none"
                                     stroke="rgba(247,244,235,.68)" stroke-width="1.1" transform="rotate(216)"/>
                            <ellipse cx="0" cy="-9" rx="4.5" ry="12" fill="none"
                                     stroke="rgba(247,244,235,.68)" stroke-width="1.1" transform="rotate(288)"/>
                            <circle r="3.8" fill="#EDD87A" opacity=".78"/>
                        </g>
                        <!-- Jasmine blossom 2 — centre -->
                        <g class="jasmine-flower" transform="translate(106,344)">
                            <ellipse cx="0" cy="-8" rx="4" ry="11" fill="none"
                                     stroke="rgba(247,244,235,.62)" stroke-width="1" transform="rotate(0)"/>
                            <ellipse cx="0" cy="-8" rx="4" ry="11" fill="none"
                                     stroke="rgba(247,244,235,.62)" stroke-width="1" transform="rotate(72)"/>
                            <ellipse cx="0" cy="-8" rx="4" ry="11" fill="none"
                                     stroke="rgba(247,244,235,.62)" stroke-width="1" transform="rotate(144)"/>
                            <ellipse cx="0" cy="-8" rx="4" ry="11" fill="none"
                                     stroke="rgba(247,244,235,.62)" stroke-width="1" transform="rotate(216)"/>
                            <ellipse cx="0" cy="-8" rx="4" ry="11" fill="none"
                                     stroke="rgba(247,244,235,.62)" stroke-width="1" transform="rotate(288)"/>
                            <circle r="3.2" fill="#EDD87A" opacity=".72"/>
                        </g>
                        <!-- Jasmine blossom 3 — right -->
                        <g class="jasmine-flower" transform="translate(160,354)">
                            <ellipse cx="0" cy="-7.5" rx="3.5" ry="10" fill="none"
                                     stroke="rgba(247,244,235,.55)" stroke-width="1" transform="rotate(36)"/>
                            <ellipse cx="0" cy="-7.5" rx="3.5" ry="10" fill="none"
                                     stroke="rgba(247,244,235,.55)" stroke-width="1" transform="rotate(108)"/>
                            <ellipse cx="0" cy="-7.5" rx="3.5" ry="10" fill="none"
                                     stroke="rgba(247,244,235,.55)" stroke-width="1" transform="rotate(180)"/>
                            <ellipse cx="0" cy="-7.5" rx="3.5" ry="10" fill="none"
                                     stroke="rgba(247,244,235,.55)" stroke-width="1" transform="rotate(252)"/>
                            <ellipse cx="0" cy="-7.5" rx="3.5" ry="10" fill="none"
                                     stroke="rgba(247,244,235,.55)" stroke-width="1" transform="rotate(324)"/>
                            <circle r="2.8" fill="#EDD87A" opacity=".65"/>
                        </g>
                        <!-- Scattered jasmine buds / pollen dots -->
                        <circle cx="80"  cy="382" r="2.2" fill="rgba(247,244,235,.38)"/>
                        <circle cx="136" cy="368" r="1.8" fill="rgba(247,244,235,.32)"/>
                        <circle cx="180" cy="362" r="1.8" fill="rgba(247,244,235,.28)"/>

                        <!-- ⑥ Syrian Dallah — large centerpiece -->
                        <!-- Ground shadow ellipse -->
                        <ellipse cx="240" cy="328" rx="78" ry="14" fill="rgba(0,0,0,.42)"/>
                        <!-- Main body -->
                        <path d="M188 318 Q180 268 186 228 Q194 185 240 178
                                 Q286 185 294 228 Q300 268 292 318 Z"
                              fill="url(#story-dl)" filter="url(#story-glow)"/>
                        <!-- Surface highlight overlay — metallic sheen -->
                        <path d="M188 318 Q180 268 186 228 Q194 185 240 178
                                 Q286 185 294 228 Q300 268 292 318 Z"
                              fill="url(#story-dl-shine)"/>
                        <!-- Decorative incised bands (Damascene metalwork pattern) -->
                        <path d="M191 275 Q240 283 289 275"
                              fill="none" stroke="#EDD87A" stroke-width="2" opacity=".62"/>
                        <path d="M192 295 Q240 303 288 295"
                              fill="none" stroke="#EDD87A" stroke-width="1.2" opacity=".4"/>
                        <path d="M189 250 Q240 258 291 250"
                              fill="none" stroke="#EDD87A" stroke-width="1.6" opacity=".5"/>
                        <path d="M192 308 Q240 314 288 308"
                              fill="none" stroke="#EDD87A" stroke-width="1" opacity=".3"/>
                        <!-- Dallah foot/base ring -->
                        <path d="M208 318 Q240 326 272 318 Q278 330 284 336
                                 Q240 343 196 336 Z"
                              fill="#8A5E20" opacity=".85"/>
                        <!-- Neck -->
                        <rect x="228" y="158" width="24" height="24" rx="6"
                              fill="url(#story-dl)"/>
                        <!-- Lid body -->
                        <ellipse cx="240" cy="158" rx="30" ry="12" fill="#EDD87A"/>
                        <!-- Lid inner ring -->
                        <ellipse cx="240" cy="154" rx="12" ry="6" fill="#C9A84C"/>
                        <!-- Lid finial knob -->
                        <ellipse cx="240" cy="147" rx="8" ry="5" fill="#EDD87A"/>
                        <circle  cx="240" cy="140" r="5.5" fill="#EDD87A"/>
                        <circle  cx="240" cy="140" r="2.5" fill="#C9A84C"/>
                        <!-- Spout (curves up-right from upper body) -->
                        <path d="M294 238 Q336 218 334 194 Q332 170 314 184"
                              fill="none" stroke="url(#story-dl)"
                              stroke-width="15" stroke-linecap="round"/>
                        <path d="M294 238 Q336 218 334 194 Q332 170 314 184"
                              fill="none" stroke="#EDD87A"
                              stroke-width="5" stroke-linecap="round" opacity=".45"/>
                        <!-- Handle (curves left from middle body) -->
                        <path d="M188 248 Q145 244 141 272 Q137 300 174 304"
                              fill="none" stroke="url(#story-dl)"
                              stroke-width="14" stroke-linecap="round"/>
                        <path d="M188 248 Q145 244 141 272 Q137 300 174 304"
                              fill="none" stroke="#EDD87A"
                              stroke-width="5" stroke-linecap="round" opacity=".38"/>
                        <!-- Handle accent dots -->
                        <circle cx="153" cy="260" r="2.8" fill="#EDD87A" opacity=".48"/>
                        <circle cx="147" cy="275" r="2.2" fill="#EDD87A" opacity=".38"/>

                        <!-- ⑦ Animated steam wisps — storySteam keyframe -->
                        <g class="story-steam-group">
                            <path class="story-steam story-steam-1"
                                  d="M328 188 Q323 169 328 150 Q333 131 329 112"
                                  fill="none" stroke="#F7F4EB" stroke-width="3.2"
                                  stroke-linecap="round" opacity=".72"/>
                            <path class="story-steam story-steam-2"
                                  d="M342 180 Q337 161 342 142 Q347 123 343 104"
                                  fill="none" stroke="#F7F4EB" stroke-width="2.6"
                                  stroke-linecap="round" opacity=".55"/>
                            <path class="story-steam story-steam-3"
                                  d="M316 196 Q311 177 316 158 Q321 139 317 120"
                                  fill="none" stroke="#F7F4EB" stroke-width="2.2"
                                  stroke-linecap="round" opacity=".42"/>
                        </g>

                        <!-- ⑧ Small finjan espresso cup — visual narrative: pot → cup -->
                        <g transform="translate(396,295)" opacity=".55">
                            <ellipse cx="0" cy="33" rx="20" ry="5.5" fill="#DDD5BF"/>
                            <path d="M-17 0 L-13 30 Q0 38 13 30 L17 0
                                     Q10 -6 0 -7 Q-10 -6 -17 0 Z"
                                  fill="#E8E0D0"/>
                            <path d="M-15 6 L-12 28 Q0 36 12 28 L15 6
                                     Q8 11 0 10 Q-8 11 -15 6 Z"
                                  fill="#8B5A2B"/>
                            <ellipse cx="0" cy="0" rx="17" ry="5.5" fill="#E8E0D0"/>
                            <ellipse cx="0" cy="0" rx="12" ry="3.8" fill="#C9A84C" opacity=".82"/>
                            <path d="M17 6 Q28 4 28 20 Q28 32 14 30"
                                  fill="none" stroke="#DDD5BF" stroke-width="7"
                                  stroke-linecap="round"/>
                            <path d="M17 6 Q28 4 28 20 Q28 32 14 30"
                                  fill="none" stroke="#EEE8DA" stroke-width="3.5"
                                  stroke-linecap="round"/>
                        </g>

                        <!-- ⑨ Scattered atmospheric gold particles -->
                        <circle cx="368" cy="82"  r="1.6" fill="#C9A84C" opacity=".42"/>
                        <circle cx="392" cy="118" r="1.2" fill="#C9A84C" opacity=".32"/>
                        <circle cx="350" cy="148" r="1.4" fill="#EDD87A" opacity=".36"/>
                        <circle cx="408" cy="165" r="1"   fill="#C9A84C" opacity=".28"/>
                        <circle cx="416" cy="96"  r="1.2" fill="#EDD87A" opacity=".24"/>
                        <circle cx="108" cy="105" r="1.6" fill="#C9A84C" opacity=".30"/>
                        <circle cx="82"  cy="148" r="1.2" fill="#EDD87A" opacity=".24"/>
                        <circle cx="132" cy="178" r="1.4" fill="#C9A84C" opacity=".22"/>
                        <!-- Gold base accent line -->
                        <line x1="178" y1="412" x2="302" y2="412"
                              stroke="#C9A84C" stroke-width="1.2" opacity=".28"/>
                        <circle cx="240" cy="412" r="2.2" fill="#C9A84C" opacity=".38"/>
                    </svg>
                </div>
            </div>

            {{-- ── Text / copy column ─────────────────────────────────────── --}}
            {{-- Translation keys are intentionally untouched                  --}}
            <div class="col-lg-6 offset-lg-1">
                {{-- Refined pill badge — warm ivory-gold token --}}
                <span class="story-badge mb-3">
                    {{ app()->getLocale() === 'ar' ? 'من نحن' : 'Who We Are' }}
                </span>
                {{-- Heading: .section-title::after is overridden per-section as a wave --}}
                <h2 class="section-title mt-2">{{ __('about.title') }}</h2>
                {{-- Luxury prose: line-height 1.9, refined color --}}
                <p class="story-prose mt-3">{{ __('about.text') }}</p>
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

                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="400" height="300" loading="lazy" decoding="async">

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

@if(\App\AI\CupReader::enabled())
    {{-- "The Cup's Secret" photo reading --}}
    <section class="cup-hero cup-promo">
        <div class="container">
            <x-cup-secret-icon />
            <div>
                <h2 class="text-gold mb-1">{{ __('cup.title') }}</h2>
                <p class="mb-0">{{ __('cup.promo') }}</p>
            </div>
            <a href="{{ route('cup-reading.show') }}" class="btn btn-gold rounded-pill px-4">{{ __('cup.reveal') }}</a>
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
