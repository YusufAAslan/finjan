@extends('layouts.app')

@section('title', __('Login'))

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
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Password') }}</label>
                    <input type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           required autocomplete="current-password"
                           placeholder="••••••••">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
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
