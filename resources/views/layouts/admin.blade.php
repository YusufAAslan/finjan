<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) – {{ __('Finjan') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body style="background:#f1f3f8;">

<div class="admin-wrapper">

    {{-- ════ Sidebar ════ --}}
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">
                <span class="brand-text"><x-brand-mark />{{ __('Finjan') }}</span>
                <span class="brand-sub">{{ __('Admin Panel') }}</span>
            </a>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-section-label">{{ __('Dashboard') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}"
                       class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="nav-icon">📊</span> {{ __('Dashboard') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.checkout.index') }}"
                       class="{{ request()->routeIs('admin.checkout.*') ? 'active' : '' }}">
                        <span class="nav-icon">🧾</span> {{ __('checkout.navigation') }}
                    </a>
                </li>
                <li class="nav-item">
                    @php($pendingOnline = \App\Models\Order::query()->online()->where('status', \App\Enums\OrderStatus::Pending->value)->count())
                    <a href="{{ route('admin.online-orders.index') }}"
                       class="{{ request()->routeIs('admin.online-orders.*') ? 'active' : '' }}">
                        <span class="nav-icon">🛍️</span> {{ __('shop.admin.navigation') }}
                        @if($pendingOnline > 0)
                            <span class="badge bg-danger rounded-pill ms-auto">{{ $pendingOnline }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.refunds.index') }}"
                       class="{{ request()->routeIs('admin.refunds.*') ? 'active' : '' }}">
                        <span class="nav-icon">↩️</span> {{ __('refunds.navigation') }}
                    </a>
                </li>
                @if(auth()->user()->isAdmin())
                <li class="nav-item">
                    <a href="{{ route('admin.reports.index') }}"
                       class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                        <span class="nav-icon">📈</span> {{ __('reports.navigation') }}
                    </a>
                </li>
                @endif
            </ul>

            <span class="nav-section-label">{{ __('Members') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.members.index') }}"
                       class="{{ request()->routeIs('admin.members.*') ? 'active' : '' }}">
                        <span class="nav-icon">👥</span> {{ __('Members') }}
                    </a>
                </li>
                @if(auth()->user()->isAdmin())
                <li class="nav-item">
                    <a href="{{ route('admin.staff.index') }}"
                       class="{{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                        <span class="nav-icon">🧑‍💼</span> {{ __('staff.navigation') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.coupons.index') }}"
                       class="{{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                        <span class="nav-icon">🏷️</span> {{ __('shop.coupons.navigation') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.push-campaigns.index') }}"
                       class="{{ request()->routeIs('admin.push-campaigns.*') ? 'active' : '' }}">
                        <span class="nav-icon">🔔</span> {{ __('campaigns.navigation') }}
                    </a>
                </li>
                @endif
            </ul>

            <span class="nav-section-label">{{ __('Menu') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.products.index') }}"
                       class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                        <span class="nav-icon">☕</span> {{ __('Products') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.menu-qr') }}"
                       class="{{ request()->routeIs('admin.menu-qr*') ? 'active' : '' }}">
                        <span class="nav-icon">▣</span> {{ __('qr.navigation') }}
                    </a>
                </li>
            </ul>

            <span class="nav-section-label">{{ __('Settings') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('home') }}" target="_blank">
                        <span class="nav-icon">🌐</span> {{ __('View Site') }}
                    </a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">
                            <span class="nav-icon">🚪</span> {{ __('Logout') }}
                        </button>
                    </form>
                </li>
            </ul>
        </nav>

        <div class="sidebar-user">
            <div class="user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
            <div>
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ __(ucfirst(auth()->user()->role)) }}</div>
            </div>
        </div>
    </aside>

    {{-- ════ Overlay (mobile) ════ --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- ════ Main ════ --}}
    <div class="admin-main">
        {{-- Topbar --}}
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm d-lg-none" id="sidebarToggle"
                        style="color:var(--fg-blue);font-size:1.3rem;">&#9776;</button>
                <h1 class="page-title">@yield('page_title', __('Dashboard'))</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                {{-- Language switcher --}}
                <a href="?lang={{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
                   class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.78rem;">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>
                <span class="text-muted" style="font-size:.8rem;">{{ now()->format('d M Y') }}</span>
            </div>
        </header>

        {{-- Flash messages --}}
        <div class="px-4 pt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2 mb-0">
                    ✓ {{ session('success') }}
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible alert-auto-dismiss d-flex align-items-center gap-2 mb-0">
                    ✕ {{ session('error') }}
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif
        </div>

        {{-- Content --}}
        <main class="admin-content">
            @yield('content')
        </main>
    </div>
</div>

{{-- ════ Delete Confirmation Modal ════ --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius:1rem;border:none;">
            <div class="modal-body text-center p-4">
                <div style="font-size:2.5rem;margin-bottom:.75rem;">🗑️</div>
                <h6 class="fw-bold mb-2">{{ __('Are you sure?') }}</h6>
                <p class="text-muted small mb-3">{{ __('This action cannot be undone.') }}</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-4"
                            id="deleteConfirmBtn">{{ __('Yes, Delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
