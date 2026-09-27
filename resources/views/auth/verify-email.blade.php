@extends('layouts.app')

@section('title', __('Verify Email Address'))

@section('content')
<x-auth-card :title="__('Verify Email Address')"
             :subtitle="__('auth.verify_hint', ['email' => auth()->user()->email])">
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-brand w-100 rounded-pill py-2 fw-600">
            {{ __('auth.verify_resend') }}
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">
        @csrf
        <button type="submit" class="btn btn-link auth-link p-0" style="font-size:.85rem;">{{ __('Logout') }}</button>
    </form>
</x-auth-card>
@endsection
