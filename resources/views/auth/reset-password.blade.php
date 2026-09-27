@extends('layouts.app')

@section('title', __('Reset Password'))

@section('content')
<x-auth-card :title="__('Reset Password')" :subtitle="__('auth.reset_hint')">
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label class="form-label" for="email">{{ __('Email') }}</label>
            <input type="email" name="email" id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $email) }}" required autocomplete="email">
            <x-field-error field="email" />
        </div>

        @include('auth._new-password')

        <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
            {{ __('Reset Password') }}
        </button>
    </form>
</x-auth-card>
@endsection
