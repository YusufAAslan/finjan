@extends('layouts.app')

@section('title', __('Register'))

@push('styles')
<style>
    /* ── Validation error feedback ─────────────────────────────────────────── */
    .field-error {
        display: flex;
        align-items: flex-start;
        gap: .35rem;
        margin-top: .35rem;
        font-size: .8125rem;     /* 13px */
        color: #dc3545;
        line-height: 1.4;
        animation: fadeInError .18s ease-out;
    }
    .field-error svg {
        flex-shrink: 0;
        margin-top: .05rem;
    }
    @keyframes fadeInError {
        from { opacity: 0; transform: translateY(-4px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* Override Bootstrap invalid-feedback so it always shows when .is-invalid is set */
    .form-control.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 .18rem rgba(220,53,69,.15);
        padding-right: 2.5rem;
        background-image: none; /* remove Bootstrap's default icon — we use our own */
    }

    /* Uniform input sizing */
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

    /* Required field asterisk — defined once, used on every mandatory label */
    .req-star {
        color: #dc3545;
        margin-inline-start: .2rem;
        font-style: normal;
    }
</style>
@endpush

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

                {{-- ── Full Name ─────────────────────────────────────────── --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Name') }}<span class="req-star" aria-hidden="true">*</span></label>
                    <input type="text" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name') }}"
                           required autofocus autocomplete="name"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'اسمك الكامل' : 'Your full name' }}">
                    @error('name')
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

                {{-- ── Email ────────────────────────────────────────────── --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Email') }}<span class="req-star" aria-hidden="true">*</span></label>
                    <input type="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           required autocomplete="email"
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

                {{-- ── Phone (required) ─────────────────────────────────── --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Phone') }}<span class="req-star" aria-hidden="true">*</span></label>
                    <input type="text" name="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           dir="ltr"
                           style="direction:ltr;unicode-bidi:plaintext;text-align:left;"
                           value="{{ old('phone') }}"
                           required autocomplete="tel"
                           placeholder="+963 9xx xxx xxx">
                    @error('phone')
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

                {{-- ── Password + Confirmation ───────────────────────────── --}}
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">{{ __('Password') }}<span class="req-star" aria-hidden="true">*</span></label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               required autocomplete="new-password"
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
                    <div class="col-6">
                        <label class="form-label">{{ __('Confirm Password') }}<span class="req-star" aria-hidden="true">*</span></label>
                        <input type="password" name="password_confirmation"
                               class="form-control"
                               required autocomplete="new-password"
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
