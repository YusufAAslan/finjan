@extends('layouts.member')

@section('title', __('Profile'))

@section('content')

<div class="row g-4">
    {{-- Profile info --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">👤 {{ __('Profile') }}</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('member.profile.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">{{ __('Name') }}</label>
                        <input type="text" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $user->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Email') }}</label>
                        <input type="email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $user->email) }}" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">{{ __('Phone') }}</label>
                        <input type="text" name="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               dir="ltr"
                               style="direction:ltr;unicode-bidi:plaintext;text-align:left;"
                               value="{{ old('phone', $user->phone) }}"
                               placeholder="+963 9xx xxx xxx">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Change Password --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">🔒 {{ __('Password') }}</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('member.profile.password') }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">
                            {{ app()->getLocale() === 'ar' ? 'كلمة المرور الحالية' : 'Current Password' }}
                        </label>
                        <input type="password" name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror"
                               required>
                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Password') }}</label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               required>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">{{ __('Confirm Password') }}</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
                </form>
            </div>
        </div>

        {{-- Membership info read-only --}}
        <div class="card border-0 shadow-sm mt-4" style="border-radius:1rem;">
            <div class="card-body p-4">
                <h6 class="fw-700 mb-3" style="color:var(--fg-blue);">🪪 {{ __('Member Card') }}</h6>
                <div class="d-flex flex-column gap-2">
                    <div>
                        <span class="text-muted" style="font-size:.8rem;">{{ __('Member Card') }}:</span>
                        <code class="ms-2" style="color:var(--fg-blue);font-size:.85rem;">{{ $user->member_card_number ?? '—' }}</code>
                    </div>
                    <div>
                        <span class="text-muted" style="font-size:.8rem;">{{ __('Member Since') }}:</span>
                        <strong class="ms-2" style="font-size:.85rem;">{{ $user->created_at->format('d M Y') }}</strong>
                    </div>
                    <div>
                        <span class="text-muted" style="font-size:.8rem;">{{ __('Points Balance') }}:</span>
                        <strong class="ms-2" style="color:var(--fg-blue);">{{ number_format($user->points_balance) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
