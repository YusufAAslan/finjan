<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <label class="form-label" for="password">{{ __('Password') }}<span class="req-star" aria-hidden="true">*</span></label>
        <x-password-input />
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="password_confirmation">{{ __('Confirm Password') }}<span class="req-star" aria-hidden="true">*</span></label>
        <x-password-input name="password_confirmation" />
    </div>
</div>
