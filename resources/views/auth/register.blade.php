@extends('layouts.app')

@section('title', __('Register'))

@section('content')
<div style="min-height:80vh;background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));
            display:flex;align-items:center;justify-content:center;padding:3rem 1rem;">
    <div class="w-100" style="max-width:480px;">

        <div class="text-center mb-4">
            <a href="{{ route('home') }}" style="font-size:2.2rem;font-weight:800;color:var(--fg-cream);text-decoration:none;">
                ☕ {{ __('Fingan') }}
            </a>
            <p style="color:rgba(247,244,235,.6);font-size:.85rem;margin-top:.3rem;">{{ __('hero.tagline') }}</p>
        </div>

        <div class="auth-card">
            <h4 class="fw-800 mb-1" style="color:var(--fg-blue);font-size:1.4rem;">{{ __('Join the Club') }}</h4>
            <p class="text-muted mb-4" style="font-size:.85rem;">
                {{ app()->getLocale() === 'ar' ? 'أنشئ حسابك واحصل على نقاط ترحيبية فورية' : 'Create your account and get instant welcome points' }}
            </p>

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label">{{ __('Name') }}</label>
                    <input type="text" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" required autofocus autocomplete="name"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'اسمك الكامل' : 'Your full name' }}">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Email') }}</label>
                    <input type="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" required autocomplete="email"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'بريدك الإلكتروني' : 'your@email.com' }}">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Phone') }}
                        <small class="text-muted fw-400">({{ app()->getLocale() === 'ar' ? 'اختياري' : 'optional' }})</small>
                    </label>
                    <input type="text" name="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone') }}"
                           placeholder="+963 9xx xxx xxx">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Password') }}</label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               required autocomplete="new-password" placeholder="••••••••">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label">{{ __('Confirm Password') }}</label>
                        <input type="password" name="password_confirmation"
                               class="form-control" required autocomplete="new-password"
                               placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
                    {{ __('Join Now') }} ✨
                </button>
            </form>

            <div class="text-center mt-4" style="font-size:.85rem;">
                <span class="text-muted">{{ __('Already have an account?') }}</span>
                <a href="{{ route('login') }}" class="text-decoration-none fw-600 ms-1"
                   style="color:var(--fg-blue);">{{ __('Login') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
