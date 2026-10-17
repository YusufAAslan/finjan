@php($c = $coupon ?? null)
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">{{ __('shop.coupons.fields.code') }}</label>
                <input type="text" name="code" maxlength="40" required style="text-transform:uppercase;"
                       class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $c?->code) }}">
                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('shop.coupons.fields.description') }}</label>
                <input type="text" name="description" maxlength="191"
                       class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $c?->description) }}">
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.type') }}</label>
                <select name="type" class="form-select @error('type') is-invalid @enderror">
                    @foreach($types as $t)
                        <option value="{{ $t->value }}" {{ old('type', $c?->type?->value) === $t->value ? 'selected' : '' }}>{{ $t->label() }}</option>
                    @endforeach
                </select>
                @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.value') }}</label>
                <input type="number" name="value" step="0.01" min="0" required
                       class="form-control @error('value') is-invalid @enderror" value="{{ old('value', $c?->value) }}">
                @error('value') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.max_discount') }}</label>
                <input type="number" name="max_discount" step="0.01" min="0"
                       class="form-control @error('max_discount') is-invalid @enderror" value="{{ old('max_discount', $c?->max_discount) }}">
                <div class="form-text">{{ __('shop.coupons.max_discount_help') }}</div>
                @error('max_discount') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.min_subtotal') }}</label>
                <input type="number" name="min_subtotal" step="0.01" min="0"
                       class="form-control @error('min_subtotal') is-invalid @enderror" value="{{ old('min_subtotal', $c?->min_subtotal ?? 0) }}">
                @error('min_subtotal') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.usage_limit') }}</label>
                <input type="number" name="usage_limit" min="1"
                       class="form-control @error('usage_limit') is-invalid @enderror" value="{{ old('usage_limit', $c?->usage_limit) }}">
                @error('usage_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('shop.coupons.fields.per_user_limit') }}</label>
                <input type="number" name="per_user_limit" min="1"
                       class="form-control @error('per_user_limit') is-invalid @enderror" value="{{ old('per_user_limit', $c?->per_user_limit) }}">
                @error('per_user_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('shop.coupons.fields.starts_at') }}</label>
                <input type="datetime-local" name="starts_at"
                       class="form-control @error('starts_at') is-invalid @enderror"
                       value="{{ old('starts_at', $c?->starts_at?->format('Y-m-d\TH:i')) }}">
                @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('shop.coupons.fields.expires_at') }}</label>
                <input type="datetime-local" name="expires_at"
                       class="form-control @error('expires_at') is-invalid @enderror"
                       value="{{ old('expires_at', $c?->expires_at?->format('Y-m-d\TH:i')) }}">
                @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $c?->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">{{ __('Active') }}</label>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary rounded-pill px-4">{{ __('Cancel') }}</a>
        </div>
    </div>
</div>
