@extends('layouts.app')

@section('title', __('Register'))

@section('content')
<x-auth-card :title="__('Join the Club')"
             :subtitle="app()->getLocale() === 'ar' ? 'أنشئ حسابك واحصل على نقاط ترحيبية فورية' : 'Create your account and get instant welcome points'">
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="name">{{ __('Name') }}<span class="req-star" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}" required autofocus autocomplete="name"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'اسمك الكامل' : 'Your full name' }}">
            <x-field-error field="name" />
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">{{ __('Email') }}<span class="req-star" aria-hidden="true">*</span></label>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required autocomplete="email"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'بريدك الإلكتروني' : 'your@email.com' }}">
            <x-field-error field="email" />
        </div>

        <div class="mb-3">
            <label class="form-label" for="phone">{{ __('Phone') }}<span class="req-star" aria-hidden="true">*</span></label>
            <input type="text" name="phone" id="phone"
                   class="form-control @error('phone') is-invalid @enderror"
                   dir="ltr" style="direction:ltr;unicode-bidi:plaintext;text-align:left;"
                   value="{{ old('phone') }}" required autocomplete="tel"
                   placeholder="+963 9xx xxx xxx">
            <x-field-error field="phone" />
        </div>

        @include('auth._new-password')

        <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
            {{ __('Join Now') }} ✨
        </button>
    </form>

    <div class="text-center mt-4" style="font-size:.85rem;">
        <span class="text-muted">{{ __('Already have an account?') }}</span>
        <a href="{{ route('login') }}" class="auth-link ms-1">{{ __('Login') }}</a>
    </div>
</x-auth-card>
@endsection
