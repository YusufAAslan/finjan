@extends('layouts.app')

@section('title', __('Login'))

@section('content')
<x-auth-card :title="__('Login')"
             :subtitle="app()->getLocale() === 'ar' ? 'أدخل بيانات حسابك للمتابعة' : 'Enter your credentials to continue'">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="email">{{ __('Email') }}</label>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required autofocus autocomplete="email"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'بريدك الإلكتروني' : 'your@email.com' }}">
            <x-field-error field="email" />
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">{{ __('Password') }}</label>
            <x-password-input autocomplete="current-password" />
        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label text-muted" for="remember" style="font-size:.83rem;">
                    {{ __('Remember me') }}
                </label>
            </div>
            <a href="{{ route('password.request') }}" class="auth-link" style="font-size:.83rem;">
                {{ __('Forgot password?') }}
            </a>
        </div>

        <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
            {{ __('Login') }}
        </button>
    </form>

    <div class="text-center mt-4" style="font-size:.85rem;">
        <span class="text-muted">{{ __("Don't have an account?") }}</span>
        <a href="{{ route('register') }}" class="auth-link ms-1">{{ __('Register') }}</a>
    </div>
</x-auth-card>
@endsection
