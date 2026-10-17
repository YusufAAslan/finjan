@php
    $fields = [
        'label' => ['col-md-6', true],
        'recipient_name' => ['col-md-6', true],
        'phone' => ['col-md-6', true],
        'city' => ['col-md-6', true],
        'area' => ['col-md-6', false],
        'building' => ['col-md-6', false],
        'street' => ['col-12', true],
        'instructions' => ['col-12', false],
    ];
@endphp
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-body p-4">
        <div class="row g-3">
            @foreach($fields as $name => [$col, $required])
                <div class="{{ $col }}">
                    <label class="form-label" for="f_{{ $name }}">{{ __("shop.fields.{$name}") }}</label>
                    <input type="{{ $name === 'phone' ? 'tel' : 'text' }}" id="f_{{ $name }}" name="{{ $name }}"
                           class="form-control @error($name) is-invalid @enderror"
                           value="{{ old($name, $address->{$name} ?? ($name === 'recipient_name' ? auth()->user()->name : ($name === 'phone' ? auth()->user()->phone : ''))) }}"
                           {{ $required ? 'required' : '' }}>
                    @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1"
                           {{ old('is_default', $address->is_default ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_default">{{ __('shop.addresses.make_default') }}</label>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
            <a href="{{ route('member.addresses.index') }}" class="btn btn-outline-secondary rounded-pill px-4">{{ __('Cancel') }}</a>
        </div>
    </div>
</div>
