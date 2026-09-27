@props(['name' => 'password', 'autocomplete' => 'new-password'])

<div class="password-field">
    <input type="password" name="{{ $name }}" id="{{ $name }}"
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
           required autocomplete="{{ $autocomplete }}" placeholder="••••••••">
    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false"
            aria-label="{{ __('Show password') }}" data-label-show="{{ __('Show password') }}"
            data-label-hide="{{ __('Hide password') }}">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
        </svg>
    </button>
</div>
<x-field-error :field="$name" />
