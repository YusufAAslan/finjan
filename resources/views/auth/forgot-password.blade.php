@extends('layouts.app')

@section('title', __('Reset Password'))

@section('content')
<x-auth-card :title="__('Reset Password')" :subtitle="__('auth.forgot_hint')">
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label class="form-label" for="email">{{ __('Email') }}</label>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required autofocus autocomplete="email">
            <x-field-error field="email" />
        </div>

        <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
            {{ __('Send Reset Link') }}
        </button>
    </form>

    <div class="text-center mt-4" style="font-size:.85rem;">
        <a href="{{ route('login') }}" class="auth-link">{{ __('Back to login') }}</a>
    </div>
</x-auth-card>
@endsection
