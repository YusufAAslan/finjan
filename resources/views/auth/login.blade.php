@extends('layouts.app')

@section('title', __('Login'))

@push('styles')
<style>
    .field-error {
        display: flex;
        align-items: flex-start;
        gap: .35rem;
        margin-top: .35rem;
        font-size: .8125rem;
        color: #dc3545;
        line-height: 1.4;
        animation: fadeInError .18s ease-out;
    }
    .field-error svg { flex-shrink: 0; margin-top: .05rem; }
    @keyframes fadeInError {
        from { opacity: 0; transform: translateY(-4px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .form-control.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 .18rem rgba(220,53,69,.15);
        background-image: none;
    }
    .auth-card .form-control {
        padding: .6rem .9rem;
        border-radius: .45rem;
        font-size: .9rem;
        transition: border-color .15s, box-shadow .15s;
    }
    .auth-card .form-control:focus {
        border-color: var(--fg-blue, #2a6dd9);
        box-shadow: 0 0 0 .2rem rgba(42,109,217,.18);
    }
    .auth-card .form-label {
        font-size: .85rem;
        font-weight: 600;
        margin-bottom: .3rem;
    }
</style>
@endpush

@section('content')
<div style="min-height:80vh;background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));
            display:flex;align-items:center;justify-content:center;padding:3rem 1rem;">
    <div class="w-100" style="max-width:440px;">

        {{-- Brand mark --}}
        <div class="text-center mb-4">
            <a href="{{ route('home') }}" style="font-size:2.2rem;font-weight:800;color:var(--fg-cream);text-decoration:none;">
                ☕ {{ __('Fingan') }}
            </a>
            <p style="color:rgba(247,244,235,.6);font-size:.85rem;margin-top:.3rem;">{{ __('hero.tagline') }}</p>
        </div>

        <div class="auth-card">
            <h4 class="fw-800 mb-1" style="color:var(--fg-blue);font-size:1.4rem;">{{ __('Login') }}</h4>
            <p class="text-muted mb-4" style="font-size:.85rem;">
                {{ app()->getLocale() === 'ar' ? 'أدخل بيانات حسابك للمتابعة' : 'Enter your credentials to continue' }}
            </p>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label">{{ __('Email') }}</label>
                    <input type="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" required autofocus autocomplete="email"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'بريدك الإلكتروني' : 'your@email.com' }}">
                    @error('email')
                        <div class="field-error" role="alert" aria-live="polite">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2.2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Password') }}</label>
                    <input type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           required autocomplete="current-password"
                           placeholder="••••••••">
                    @error('password')
                        <div class="field-error" role="alert" aria-live="polite">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2.2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label text-muted" for="remember" style="font-size:.83rem;">
                            {{ __('Remember me') }}
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
                    {{ __('Login') }}
                </button>
            </form>

            <div class="text-center mt-4" style="font-size:.85rem;">
                <span class="text-muted">{{ __("Don't have an account?") }}</span>
                <a href="{{ route('register') }}" class="text-decoration-none fw-600 ms-1"
                   style="color:var(--fg-blue);">{{ __('Register') }}</a>
            </div>

            {{-- Demo credentials helper --}}
            <div class="mt-4 p-3 rounded-3" style="background:#f8f9ff;border:1px solid #e2e8f0;">
                <p class="mb-2 fw-600" style="font-size:.75rem;color:var(--fg-blue);">
                    🔑 {{ app()->getLocale() === 'ar' ? 'حسابات تجريبية' : 'Demo Accounts' }}
                </p>
                <div style="font-size:.72rem;color:#6b7280;line-height:1.9;">
                    Admin: admin@fingan.com / password<br>
                    Member: member@finjan.com / password
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
