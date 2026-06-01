<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) – {{ __('Fingan') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body style="background:#f1f3f8;">

<div class="admin-wrapper">

    {{-- ════ Sidebar ════ --}}
    <aside class="admin-sidebar" id="adminSidebar">

        {{-- Brand --}}
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">
                <span class="brand-text">☕ {{ __('Fingan') }}</span>
                <span class="brand-sub">لوحة الإدارة</span>
            </a>
        </div>

        {{-- ── Navigation ─────────────────────────────────────────────────────── --}}
        <nav class="sidebar-nav">

            {{-- Dashboard — admin & staff ──────────────────────────────────── --}}
            @hasanyrole('admin|staff')
            <span class="nav-section-label">{{ __('Dashboard') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}"
                       class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="nav-icon">📊</span> {{ __('Dashboard') }}
                    </a>
                </li>
            </ul>
            @endhasanyrole

            {{-- Members — admin & staff see the list / edit
                 Add Member sub-link — admin only (manage-users permission) ──── --}}
            @can('manage-members')
            <span class="nav-section-label">{{ __('Members') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.members.index') }}"
                       class="{{ request()->routeIs('admin.members.index') ? 'active' : '' }}">
                        <span class="nav-icon">👥</span> {{ __('Members') }}
                    </a>
                </li>

                @can('manage-users')
                <li class="nav-item">
                    <a href="{{ route('admin.members.create') }}"
                       class="{{ request()->routeIs('admin.members.create') ? 'active' : '' }}">
                        <span class="nav-icon">➕</span> {{ __('Add Member') }}
                    </a>
                </li>
                @endcan
            </ul>
            @endcan

            {{-- Products — admin & staff ──────────────────────────────────── --}}
            @can('manage-products')
            <span class="nav-section-label">{{ __('Menu') }}</span>
            <ul class="list-unstyled mb-0">
                <li class="nav-item">
                    <a href="{{ route('admin.products.index') }}"
                       class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                        <span class="nav-icon">☕</span> {{ __('Products') }}
                    </a>
                </li>
                @role('admin')
                <li class="nav-item">
                    <a href="{{ route('admin.products.create') }}"
                       class="{{ request()->routeIs('admin.products.create') ? 'active' : '' }}">
                        <span class="nav-icon">➕</span> {{ __('Add') }} {{ __('Products') }}
                    </a>
                </li>
                @endrole
            </ul>
            @endcan

            {{-- Settings — all authenticated users in admin area ───────────── --}}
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

        {{-- ── Logged-in user strip ───────────────────────────────────────────── --}}
        <div class="sidebar-user">
            <div class="user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
            <div>
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ __(ucfirst(auth()->user()->role)) }}</div>
            </div>
        </div>

        {{-- ── DEV: Role & Permission Inspector ──────────────────────────────── --}}
        @if(config('app.debug'))
        <div style="margin:1rem .75rem 0;padding:.85rem;border-radius:.75rem;
                    background:rgba(0,0,0,.25);border:1px solid rgba(255,255,255,.1);
                    font-size:.72rem;color:rgba(247,244,235,.8);">

            {{-- Header --}}
            <div style="font-weight:700;letter-spacing:.04em;color:#fbbf24;margin-bottom:.6rem;
                        display:flex;align-items:center;gap:.4rem;">
                🔍 {{ __('debug.panel_title') }}
            </div>

            {{-- Roles --}}
            <div style="margin-bottom:.5rem;">
                <span style="opacity:.6;font-size:.68rem;text-transform:uppercase;
                             letter-spacing:.06em;">{{ __('debug.roles') }}</span>
                <div style="margin-top:.3rem;display:flex;flex-wrap:wrap;gap:.3rem;">
                    @forelse(auth()->user()->getRoleNames() as $role)
                        <span style="padding:.15rem .5rem;border-radius:999px;font-size:.68rem;font-weight:600;
                            background:{{ $role === 'admin' ? '#dc2626' : ($role === 'staff' ? '#d97706' : '#2563eb') }};
                            color:#fff;">
                            {{ $role }}
                        </span>
                    @empty
                        <span style="color:#f87171;font-size:.68rem;">— no roles assigned —</span>
                    @endforelse
                </div>
            </div>

            {{-- Permissions (collapsible) --}}
            <div>
                <span style="opacity:.6;font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;">
                    {{ __('debug.permissions') }}
                    ({{ auth()->user()->getAllPermissions()->count() }})
                </span>
                <div style="margin-top:.3rem;display:flex;flex-wrap:wrap;gap:.25rem;">
                    @foreach(auth()->user()->getAllPermissions()->pluck('name') as $perm)
                        <span style="padding:.1rem .4rem;border-radius:.3rem;font-size:.65rem;
                                     background:rgba(255,255,255,.1);color:rgba(247,244,235,.9);">
                            {{ $perm }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Warning --}}
            <div style="margin-top:.65rem;padding-top:.5rem;border-top:1px solid rgba(255,255,255,.1);
                        font-size:.65rem;color:#fca5a5;font-style:italic;">
                ⚠ {{ __('debug.warning') }}
            </div>
        </div>
        @endif
        {{-- ── end DEV panel ─────────────────────────────────────────────────── --}}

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
                <p class="text-muted small mb-3">{{ __('Are you sure? This cannot be undone.') }}</p>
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
