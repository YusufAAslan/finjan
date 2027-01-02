<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Finjan')) – {{ __('Finjan') }}</title>
    <meta name="description" content="@yield('meta_description', __('hero.subtitle'))">
    <x-pwa-head />


    @vite(['resources/scss/app.scss', 'resources/js/app.js'])

    @stack('styles')
</head>
<body>

{{-- ════════ Navbar ════════ --}}
@php($cartCount = app(\App\Shop\CartService::class)->count())
<nav class="navbar navbar-expand-lg navbar-fingan sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <span class="brand-logo-text"><x-brand-mark />{{ __('Finjan') }}</span>
            <span class="brand-sub">تفاصيل تصنع الفرق</span>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <a href="{{ route('cart.show') }}" class="cart-link" aria-label="{{ __('shop.cart.title') }}">
                🛒
                <span class="cart-badge {{ $cartCount > 0 ? '' : 'd-none' }}" data-cart-count>{{ $cartCount }}</span>
            </a>
            <button type="button" class="pwa-only btn btn-sm btn-gold rounded-pill px-3 pwa-install-btn" data-pwa-install-action>
                <x-pwa-icon /> {{ __('pwa.install_short') }}
            </button>
            <button class="navbar-toggler border-0" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false"
                    aria-label="{{ __('nav.toggle') }}">
                <span style="color:var(--fg-cream);font-size:1.4rem;">&#9776;</span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto gap-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}"
                       href="{{ route('home') }}">{{ __('Home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('menu') ? 'active' : '' }}"
                       href="{{ route('menu') }}">{{ __('Menu') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('membership') ? 'active' : '' }}"
                       href="{{ route('membership') }}">{{ __('Coffee Club') }}</a>
                </li>
                @if(\App\AI\CupReader::enabled())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('cup-reading.show') ? 'active' : '' }}"
                           href="{{ route('cup-reading.show') }}">{{ __('cup.title') }} <span aria-hidden="true">✨</span></a>
                    </li>
                @endif
            </ul>

            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <button type="button" class="pwa-only d-none d-lg-inline-flex btn btn-sm btn-outline-gold rounded-pill px-3 pwa-install-btn" data-pwa-install-action>
                    <x-pwa-icon /> {{ __('pwa.install') }}
                </button>

                {{-- Cart (desktop; the mobile one sits in the top bar) --}}
                <a href="{{ route('cart.show') }}" class="cart-link d-none d-lg-inline-flex" aria-label="{{ __('shop.cart.title') }}">
                    🛒
                    <span class="cart-badge {{ $cartCount > 0 ? '' : 'd-none' }}" data-cart-count>{{ $cartCount }}</span>
                </a>

                {{-- Language Switcher --}}
                <a href="?lang={{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
                   class="btn btn-sm btn-outline-light rounded-pill px-3"
                   style="font-size:.8rem;border-color:rgba(247,244,235,.35);">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>

                @auth
                    @if(auth()->user()->isAdmin() || auth()->user()->isStaff())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-gold rounded-pill px-3">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('member.dashboard') }}" class="btn btn-sm btn-gold rounded-pill px-3">
                            {{ __('Dashboard') }}
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="d-inline"
                          @if(auth()->user()->isMember()) data-push-logout data-push-unsubscribe-url="{{ route('member.push-subscriptions.destroy') }}" @endif>
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light rounded-pill px-3"
                                style="border-color:rgba(247,244,235,.35);font-size:.8rem;">
                            {{ __('Logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light rounded-pill px-3"
                       style="border-color:rgba(247,244,235,.35);font-size:.82rem;">{{ __('Login') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-sm btn-gold rounded-pill px-3">
                        {{ __('Join the Club') }}
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- ════════ Flash Messages ════════ --}}
@if(session('success') || session('error') || session('info'))
<div class="container mt-3">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2">
            <span>✓</span> {{ session('success') }}
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2">
            <span>✕</span> {{ session('error') }}
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible alert-auto-dismiss">
            {{ session('info') }}
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    @endif
</div>
@endif

{{-- ════════ Page Content ════════ --}}
@yield('content')

{{-- ════════ Footer ════════ --}}
<footer class="footer-fingan">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4">
                <x-brand-emblem class="mb-3" />
                <div class="footer-tagline">{{ __('hero.tagline') }}</div>
                <p class="mt-3" style="font-size:.85rem;line-height:1.75;">{{ __('about.text') }}</p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h6>{{ __('Menu') }}</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
                    <li class="mb-2"><a href="{{ route('menu') }}">{{ __('Menu') }}</a></li>
                    <li class="mb-2"><a href="{{ route('membership') }}">{{ __('Coffee Club') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>{{ __('Join the Club') }}</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="{{ route('register') }}">{{ __('Register') }}</a></li>
                    <li class="mb-2"><a href="{{ route('login') }}">{{ __('Login') }}</a></li>
                    <li class="mb-2 pwa-only">
                        <a href="#" data-pwa-install-action>{{ __('pwa.install') }}</a>
                    </li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>{{ __('Coffee Club') }}</h6>
                <p style="font-size:.85rem;">{{ __('club.subtitle') }}</p>
                <a href="{{ route('register') }}" class="btn btn-gold btn-sm rounded-pill px-4 mt-1">
                    {{ __('Join Now') }}
                </a>
            </div>
        </div>
        <hr class="footer-divider">
        <p class="footer-copy">
            &copy; {{ date('Y') }} {{ __('Finjan') }} &mdash; {{ __('All rights reserved.') }}
        </p>
    </div>
</footer>

<x-pwa-install />

@stack('scripts')
</body>
</html>
