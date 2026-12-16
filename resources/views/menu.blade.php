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

                    @if($product->image)
                        {{-- ── Uploaded image: use the hashed storage path ── --}}
                        <img src="{{ asset('storage/' . $product->image) }}"
                             alt="{{ $product->name }}" loading="lazy">
                    @else
                        {{-- ══════════════════════════════════════════════════
                             Context-aware SVG placeholder.
                             Evaluates category slug + name + product name to
                             pick the richest matching illustration:
                               dallah   → Arabic / traditional coffee
                               cold     → Cold drinks, frappé, juice
                               sweet    → Sweets, maamoul, desserts
                               espresso → All modern / hot espresso drinks (default)
                        ══════════════════════════════════════════════════ --}}
                        @php
                            $slug  = strtolower($product->category->slug ?? '');
                            $cname = strtolower($product->category->name ?? '');
                            $pname = strtolower($product->name ?? '');
                            $ctx   = "{$slug} {$cname} {$pname}";

                            // Arabic / traditional coffee keywords (AR + EN)
                            $isArabic = str_contains($ctx, 'arabic')
                                     || str_contains($ctx, 'traditional')
                                     || str_contains($ctx, 'عربي')
                                     || str_contains($ctx, 'دلة')
                                     || str_contains($ctx, 'قهوة عربية')
                                     || str_contains($ctx, 'قهوه');

                            // Cold drinks keywords
                            $isCold = str_contains($ctx, 'cold')
                                   || str_contains($ctx, 'frappe')
                                   || str_contains($ctx, 'frappé')
                                   || str_contains($ctx, 'iced')
                                   || str_contains($ctx, 'juice')
                                   || str_contains($ctx, 'بارد')
                                   || str_contains($ctx, 'مثلج')
                                   || str_contains($ctx, 'عصير')
                                   || str_contains($ctx, 'سموثي');

                            // Sweets / pastry keywords
                            $isSweet = str_contains($ctx, 'sweet')
                                    || str_contains($ctx, 'maamoul')
                                    || str_contains($ctx, 'dessert')
                                    || str_contains($ctx, 'pastry')
                                    || str_contains($ctx, 'حلوى')
                                    || str_contains($ctx, 'معمول')
                                    || str_contains($ctx, 'كعك')
                                    || str_contains($ctx, 'حلويات')
                                    || str_contains($ctx, 'بسكويت');

                            // Precedence: arabic > cold > sweet > espresso (default)
                            if ($isArabic)     { $svgType = 'dallah';  }
                            elseif ($isCold)   { $svgType = 'cold';    }
                            elseif ($isSweet)  { $svgType = 'sweet';   }
                            else               { $svgType = 'espresso';}

                            // Unique gradient / filter ID prefix per product
                            $uid = 'p' . $product->id;
                        @endphp

                        {{-- ──────────────────────────────────────────────────
                             SVG 1 — Golden Syrian Dallah (Arabic coffee)
                             Animated steam wisps escape from the spout tip.
                        ────────────────────────────────────────────────── --}}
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
                            <!-- Background -->
                            <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                            <!-- Subtle arabesque corner dots -->
                            <circle cx="38"  cy="38"  r="2.2" fill="#C9A84C" opacity=".18"/>
                            <circle cx="362" cy="38"  r="2.2" fill="#C9A84C" opacity=".18"/>
                            <circle cx="38"  cy="262" r="2.2" fill="#C9A84C" opacity=".18"/>
                            <circle cx="362" cy="262" r="2.2" fill="#C9A84C" opacity=".18"/>
                            <circle cx="200" cy="28"  r="2"   fill="#C9A84C" opacity=".12"/>
                            <!-- Dallah base shadow -->
                            <ellipse cx="200" cy="216" rx="60" ry="11" fill="rgba(0,0,0,.35)"/>
                            <!-- Dallah body -->
                            <path d="M152 202 Q145 162 152 130 Q160 98 200 93 Q240 98 248 130 Q255 162 248 202 Z"
                                  fill="url(#dl-{{ $uid }})" filter="url(#glow-{{ $uid }})"/>
                            <!-- Decorative band -->
                            <path d="M156 166 Q200 172 244 166"
                                  fill="none" stroke="#EDD87A" stroke-width="1.8" opacity=".65"/>
                            <path d="M158 180 Q200 186 242 180"
                                  fill="none" stroke="#EDD87A" stroke-width="1"   opacity=".4"/>
                            <!-- Neck -->
                            <rect x="191" y="76" width="18" height="20" rx="5"
                                  fill="url(#dl-{{ $uid }})"/>
                            <!-- Lid -->
                            <ellipse cx="200" cy="76" rx="22" ry="9" fill="#EDD87A"/>
                            <ellipse cx="200" cy="72" rx="8"  ry="4" fill="#C9A84C"/>
                            <circle  cx="200" cy="67" r="4.5" fill="#EDD87A"/>
                            <!-- Spout -->
                            <path d="M248 142 Q278 126 276 108 Q274 92 260 102"
                                  fill="none" stroke="url(#dl-{{ $uid }})"
                                  stroke-width="11" stroke-linecap="round"/>
                            <!-- Handle -->
                            <path d="M152 152 Q118 148 115 168 Q112 188 146 190"
                                  fill="none" stroke="url(#dl-{{ $uid }})"
                                  stroke-width="10" stroke-linecap="round"/>
                            <!-- Animated steam wisps from spout tip -->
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
                                  letter-spacing="3.5" opacity=".9">FINJAN</text>
                        </svg>

                        {{-- ──────────────────────────────────────────────────
                             SVG 2 — Icy Cold Drink / Frappé glass
                             Geometric ice-cube micro-particles drift gently.
                        ────────────────────────────────────────────────── --}}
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
                            <!-- Background -->
                            <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                            <!-- Ambient cold glow -->
                            <ellipse cx="200" cy="160" rx="88" ry="95" fill="#3A9CC4" opacity=".06"/>
                            <!-- Liquid fill -->
                            <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                  fill="url(#liq-{{ $uid }})"/>
                            <!-- Glass walls overlay -->
                            <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                  fill="url(#gl-{{ $uid }})"/>
                            <path d="M169 82 L173 232 Q200 246 227 232 L231 82 Z"
                                  fill="none" stroke="rgba(255,255,255,.38)" stroke-width="1.8"/>
                            <!-- Rim ellipse -->
                            <ellipse cx="200" cy="82" rx="31" ry="8"
                                     fill="none" stroke="rgba(255,255,255,.52)" stroke-width="2.2"/>
                            <!-- Ice cubes (geometric micro-particles) -->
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
                            <!-- Gold straw -->
                            <rect x="220" y="52" width="5.5" height="135" rx="2.8"
                                  fill="#C9A84C" opacity=".9"/>
                            <!-- Condensation droplets on glass -->
                            <circle cx="172" cy="138" r="2.2" fill="rgba(255,255,255,.42)"/>
                            <circle cx="169" cy="162" r="1.6" fill="rgba(255,255,255,.32)"/>
                            <circle cx="230" cy="118" r="2"   fill="rgba(255,255,255,.38)"/>
                            <circle cx="228" cy="152" r="1.6" fill="rgba(255,255,255,.28)"/>
                            <circle cx="174" cy="192" r="1.4" fill="rgba(255,255,255,.25)"/>
                            <!-- Base shadow -->
                            <ellipse cx="200" cy="238" rx="28" ry="6" fill="rgba(0,0,0,.28)"/>
                            <text x="200" y="268" text-anchor="middle" font-size="11"
                                  fill="#C9A84C" font-family="Georgia,serif"
                                  letter-spacing="3.5" opacity=".9">FINJAN</text>
                        </svg>

                        {{-- ──────────────────────────────────────────────────
                             SVG 3 — Maamoul / Middle-Eastern pastry
                             Traditional geometric mold pattern carved on top.
                        ────────────────────────────────────────────────── --}}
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
                            <!-- Background -->
                            <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                            <!-- Plate shadow -->
                            <ellipse cx="200" cy="228" rx="76" ry="11" fill="rgba(0,0,0,.32)"/>
                            <!-- Decorative plate rim -->
                            <ellipse cx="200" cy="222" rx="74" ry="13" fill="#C9A84C" opacity=".18"/>
                            <ellipse cx="200" cy="222" rx="74" ry="13" fill="none"
                                     stroke="#C9A84C" stroke-width="1.4" opacity=".45"/>
                            <!-- Main maamoul body -->
                            <ellipse cx="200" cy="175" rx="56" ry="50" fill="url(#ps-{{ $uid }})"/>
                            <!-- Top dome sheen -->
                            <ellipse cx="200" cy="175" rx="56" ry="50" fill="url(#sheen-{{ $uid }})"/>
                            <!-- Mold carving: outer ring -->
                            <circle cx="200" cy="164" r="24" fill="none"
                                    stroke="#8A5E20" stroke-width="1.8" opacity=".6"/>
                            <!-- Mold carving: inner ring -->
                            <circle cx="200" cy="164" r="14" fill="none"
                                    stroke="#8A5E20" stroke-width="1.2" opacity=".5"/>
                            <!-- 8 radial spokes of the traditional mold -->
                            @for ($i = 0; $i < 8; $i++)
                                @php
                                    $rad = deg2rad($i * 45);
                                    $x2  = round(200 + 24 * cos($rad), 2);
                                    $y2  = round(164 + 24 * sin($rad), 2);
                                @endphp
                                <line x1="200" y1="164" x2="{{ $x2 }}" y2="{{ $y2 }}"
                                      stroke="#8A5E20" stroke-width="1.2" opacity=".42"/>
                            @endfor
                            <!-- Powdered sugar highlights -->
                            <circle cx="184" cy="150" r="2.2" fill="#FFF" opacity=".58"/>
                            <circle cx="217" cy="146" r="2"   fill="#FFF" opacity=".48"/>
                            <circle cx="200" cy="146" r="2.6" fill="#FFF" opacity=".68"/>
                            <!-- Smaller maamoul flanking -->
                            <ellipse cx="136" cy="212" rx="26" ry="22"
                                     fill="url(#ps-{{ $uid }})" opacity=".72"/>
                            <ellipse cx="264" cy="214" rx="24" ry="20"
                                     fill="url(#ps-{{ $uid }})" opacity=".68"/>
                            <text x="200" y="258" text-anchor="middle" font-size="11"
                                  fill="#C9A84C" font-family="Georgia,serif"
                                  letter-spacing="3.5" opacity=".9">FINJAN</text>
                        </svg>

                        {{-- ──────────────────────────────────────────────────
                             SVG 4 — Porcelain Espresso Cup (default fallback)
                             Rich crema layer + animated steam wisps.
                        ────────────────────────────────────────────────── --}}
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
                            <!-- Background -->
                            <rect width="400" height="300" fill="url(#bg-{{ $uid }})"/>
                            <!-- Saucer shadow -->
                            <ellipse cx="200" cy="232" rx="74" ry="11" fill="rgba(0,0,0,.32)"/>
                            <!-- Saucer -->
                            <ellipse cx="200" cy="226" rx="72" ry="13" fill="url(#cup-{{ $uid }})"/>
                            <ellipse cx="200" cy="224" rx="72" ry="13" fill="url(#cup-{{ $uid }})"/>
                            <ellipse cx="200" cy="222" rx="52" ry="9"  fill="#E4DCCC"/>
                            <!-- Cup body -->
                            <path d="M167 150 L173 220 Q200 232 227 220 L233 150
                                     Q218 143 200 141 Q182 143 167 150 Z"
                                  fill="url(#cup-{{ $uid }})"/>
                            <!-- Coffee + crema fill -->
                            <path d="M169 158 L173 214 Q200 226 227 214 L231 158
                                     Q216 166 200 164 Q184 166 169 158 Z"
                                  fill="url(#cof-{{ $uid }})"/>
                            <!-- Crema ellipse (golden espresso foam) -->
                            <ellipse cx="200" cy="158" rx="31" ry="8.5" fill="#C9A84C" opacity=".87"/>
                            <ellipse cx="200" cy="158" rx="31" ry="8.5" fill="none"
                                     stroke="#EDD87A" stroke-width="1" opacity=".55"/>
                            <!-- Crema swirl detail -->
                            <path d="M183 157 Q192 151 200 158 Q208 165 217 157"
                                  fill="none" stroke="#EDD87A" stroke-width="1.8"
                                  opacity=".85" stroke-linecap="round"/>
                            <!-- Cup rim -->
                            <ellipse cx="200" cy="150" rx="33" ry="9.5" fill="url(#cup-{{ $uid }})"/>
                            <ellipse cx="200" cy="150" rx="33" ry="9.5" fill="none"
                                     stroke="#C5BBА8" stroke-width="1"/>
                            <!-- Handle -->
                            <path d="M233 164 Q255 160 255 183 Q255 205 231 200"
                                  fill="none" stroke="url(#cup-{{ $uid }})"
                                  stroke-width="13" stroke-linecap="round"/>
                            <path d="M233 164 Q255 160 255 183 Q255 205 231 200"
                                  fill="none" stroke="#E8E0CF"
                                  stroke-width="7" stroke-linecap="round"/>
                            <!-- Animated steam wisps from cup top -->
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
                                  letter-spacing="3.5" opacity=".9">FINJAN</text>
                        </svg>
                        @endif
                    @endif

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
