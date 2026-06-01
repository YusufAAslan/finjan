@extends('layouts.admin')

@section('title', __('Add Member'))
@section('page_title', __('Add Member'))

@section('content')
<div class="row g-4 justify-content-center">
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4" style="border-radius:1rem 1rem 0 0;">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">
                    👤 {{ __('New Member') }}
                </h6>
            </div>
            <div class="card-body p-4">

                <form method="POST" action="{{ route('admin.members.store') }}">
                    @csrf

                    {{-- ── Identity ── --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label class="form-label fw-600">{{ __('Name') }}</label>
                            <input type="text" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}"
                                   placeholder="{{ app()->getLocale() === 'ar' ? 'الاسم الكامل' : 'Full name' }}"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-600">{{ __('Email') }}</label>
                            <input type="email" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}"
                                   placeholder="example@email.com"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-600">{{ __('Phone') }}</label>
                            <input type="text" name="phone"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone') }}"
                                   placeholder="+963 9xx xxx xxx">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4">

                    {{-- ── Password ── --}}
                    <h6 class="fw-700 mb-3" style="color:var(--fg-blue);">🔒 {{ __('Set Password') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-600">{{ __('Password') }}</label>
                            <input type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password"
                                   required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-600">{{ __('Confirm Password') }}</label>
                            <input type="password" name="password_confirmation"
                                   class="form-control"
                                   autocomplete="new-password"
                                   required>
                        </div>
                    </div>

                    <hr class="my-4">

                    {{-- ── Club settings ── --}}
                    <h6 class="fw-700 mb-3" style="color:var(--fg-blue);">⭐ {{ __('Initial Points') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-600">{{ __('Initial Points') }}</label>
                            <input type="number" name="initial_points"
                                   class="form-control @error('initial_points') is-invalid @enderror"
                                   value="{{ old('initial_points', 0) }}"
                                   min="0">
                            @error('initial_points')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted" style="font-size:.75rem;">
                                {{ __('Initial Points Hint') }}
                            </div>
                        </div>

                        <div class="col-md-4 d-flex align-items-center pt-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox"
                                       name="is_active" id="is_active"
                                       value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-600" for="is_active">
                                    {{ __('Active') }}
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- ── Actions ── --}}
                    <div class="d-flex gap-2 pt-2">
                        <button type="submit" class="btn btn-brand rounded-pill px-5">
                            {{ __('Save') }}
                        </button>
                        <a href="{{ route('admin.members.index') }}"
                           class="btn btn-outline-secondary rounded-pill px-4">
                            {{ __('Cancel') }}
                        </a>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>
@endsection
