<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) – {{ __('Finjan') }}</title>
    <x-pwa-head />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body style="background:#f1f3f8;">

{{-- ════ Topbar ════ --}}
<nav class="navbar-fingan sticky-top d-flex align-items-center justify-content-between px-4"
     style="height:60px;padding:0;">
    <a href="{{ route('home') }}" class="text-decoration-none d-flex align-items-center gap-2">
        <span style="font-size:1.3rem;font-weight:800;color:var(--fg-cream);"><x-brand-mark />{{ __('Finjan') }}</span>
    </a>
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="pwa-only btn btn-sm btn-gold rounded-pill px-3 pwa-install-btn" data-pwa-install-action>
            <x-pwa-icon /> <span class="d-none d-sm-inline">{{ __('pwa.install') }}</span><span class="d-sm-none">{{ __('pwa.install_short') }}</span>
        </button>
        <a href="?lang={{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
           class="btn btn-sm btn-outline-light rounded-pill px-3"
           style="border-color:rgba(247,244,235,.35);font-size:.8rem;">
           {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
        </a>
        <span class="d-none d-md-inline" style="color:rgba(247,244,235,.7);font-size:.85rem;">
            مرحباً، {{ auth()->user()->name }}
        </span>
        <form method="POST" action="{{ route('logout') }}" class="d-inline"
              data-push-logout data-push-unsubscribe-url="{{ route('member.push-subscriptions.destroy') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light rounded-pill px-3"
                    style="border-color:rgba(247,244,235,.35);font-size:.78rem;">
                {{ __('Logout') }}
            </button>
        </form>
    </div>
</nav>

<div class="container-fluid" style="max-width:1100px;">
    <div class="row mt-4 g-4">
        {{-- ════ Sidebar ════ --}}
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-3">
                    <div class="text-center mb-3 pt-2">
                        <div style="width:64px;height:64px;border-radius:50%;background:var(--fg-blue);
                             color:var(--fg-cream);font-size:1.6rem;font-weight:700;
                             display:flex;align-items:center;justify-content:center;margin:0 auto .75rem;">
                            {{ mb_substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <div style="font-weight:700;color:var(--fg-blue);font-size:.95rem;">
                            {{ auth()->user()->name }}
                        </div>
                        <div class="badge bg-warning text-dark mt-1" style="font-size:.7rem;">
                            {{ __(ucfirst(auth()->user()->role)) }}
                        </div>
                    </div>
                    <hr class="my-2">
                    <nav class="d-flex flex-column gap-1">
                        <a href="{{ route('member.dashboard') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none
                                  {{ request()->routeIs('member.dashboard') ? 'fw-600' : '' }}"
                           style="font-size:.88rem;color:{{ request()->routeIs('member.dashboard') ? 'var(--fg-blue)' : '#4b5563' }};
                                  background:{{ request()->routeIs('member.dashboard') ? 'rgba(30,58,138,.08)' : 'transparent' }};">
                            📊 {{ __('Dashboard') }}
                        </a>
                        <a href="{{ route('member.points') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:{{ request()->routeIs('member.points') ? 'var(--fg-blue)' : '#4b5563' }};
                                  background:{{ request()->routeIs('member.points') ? 'rgba(30,58,138,.08)' : 'transparent' }};">
                            ⭐ {{ __('Points History') }}
                        </a>
                        <a href="{{ route('member.orders.index') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:{{ request()->routeIs('member.orders.*') ? 'var(--fg-blue)' : '#4b5563' }};
                                  background:{{ request()->routeIs('member.orders.*') ? 'rgba(30,58,138,.08)' : 'transparent' }};">
                            🧾 {{ __('shop.nav.my_orders') }}
                        </a>
                        <a href="{{ route('member.addresses.index') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:{{ request()->routeIs('member.addresses.*') ? 'var(--fg-blue)' : '#4b5563' }};
                                  background:{{ request()->routeIs('member.addresses.*') ? 'rgba(30,58,138,.08)' : 'transparent' }};">
                            📍 {{ __('shop.nav.my_addresses') }}
                        </a>
                        <a href="{{ route('cart.show') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:#4b5563;">
                            🛒 {{ __('shop.cart.title') }}
                        </a>
                        <a href="{{ route('member.profile') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:{{ request()->routeIs('member.profile') ? 'var(--fg-blue)' : '#4b5563' }};
                                  background:{{ request()->routeIs('member.profile') ? 'rgba(30,58,138,.08)' : 'transparent' }};">
                            👤 {{ __('Profile') }}
                        </a>
                        <hr class="my-1">
                        <a href="{{ route('menu') }}"
                           class="d-flex align-items-center gap-2 px-3 py-2 rounded-2 text-decoration-none"
                           style="font-size:.88rem;color:#4b5563;">
                            ☕ {{ __('Our Menu') }}
                        </a>
                    </nav>
                </div>
            </div>
        </div>

        {{-- ════ Content ════ --}}
        <div class="col-lg-9">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2 mb-3">
                    ✓ {{ session('success') }}
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2 mb-3">
                    ✕ {{ session('error') }}
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<div class="pb-5"></div>

<x-pwa-install />

@stack('scripts')
</body>
</html>
