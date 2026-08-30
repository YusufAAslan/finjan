<x-validation-summary class="mb-4" />

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label @error('name') is-invalid-label @enderror">{{ __('Name') }}</label>
                <input type="text" name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $staff->name ?? '') }}"
                       @error('name') aria-invalid="true" @enderror
                       required>
                <x-field-error field="name" />
            </div>
            <div class="col-md-6">
                <label class="form-label @error('email') is-invalid-label @enderror">{{ __('Email') }}</label>
                <input type="email" name="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $staff->email ?? '') }}"
                       @error('email') aria-invalid="true" @enderror
                       required>
                <x-field-error field="email" />
            </div>
            <div class="col-md-6">
                <label class="form-label @error('phone') is-invalid-label @enderror">{{ __('Phone') }}</label>
                <input type="text" name="phone"
                       class="form-control @error('phone') is-invalid @enderror"
                       dir="ltr" style="direction:ltr;unicode-bidi:plaintext;text-align:left;"
                       value="{{ old('phone', $staff->phone ?? '') }}"
                       @error('phone') aria-invalid="true" @enderror
                       placeholder="+963 9xx xxx xxx">
                <x-field-error field="phone" />
            </div>
            <div class="col-md-6">
                <label class="form-label @error('password') is-invalid-label @enderror">{{ __('staff.password') }}</label>
                <input type="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       @error('password') aria-invalid="true" @enderror
                       {{ isset($staff) ? '' : 'required' }}>
                @if(isset($staff))
                    <div class="form-text">{{ __('staff.password_optional') }}</div>
                @endif
                <x-field-error field="password" />
            </div>
            <div class="col-md-6">
                <label class="form-label @error('password_confirmation') is-invalid-label @enderror">{{ __('staff.password_confirmation') }}</label>
                <input type="password" name="password_confirmation"
                       class="form-control @error('password_confirmation') is-invalid @enderror"
                       @error('password_confirmation') aria-invalid="true" @enderror
                       {{ isset($staff) ? '' : 'required' }}>
                <x-field-error field="password_confirmation" />
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $staff->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label fw-600" for="is_active">{{ __('Active') }}</label>
                </div>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
                <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    {{ __('Cancel') }}
                </a>
            </div>
        </div>
    </div>
</div>
