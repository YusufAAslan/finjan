@extends('layouts.admin')

@section('title', __('campaigns.create'))
@section('page_title', __('campaigns.create'))

@section('content')
<form method="POST" action="{{ route('admin.push-campaigns.store') }}">
    @csrf
    <x-validation-summary class="mb-4" />

    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-body p-4">
            <div class="row g-3">
                @foreach(['ar' => 'rtl', 'en' => 'ltr'] as $lang => $dir)
                    <div class="col-md-6">
                        <label class="form-label @error("title_{$lang}") is-invalid-label @enderror">{{ __("campaigns.fields.title_{$lang}") }}</label>
                        <input type="text" name="title_{{ $lang }}" dir="{{ $dir }}" maxlength="80"
                               class="form-control @error("title_{$lang}") is-invalid @enderror"
                               value="{{ old("title_{$lang}") }}" required>
                        <x-field-error field="title_{{ $lang }}" />

                        <label class="form-label mt-3 @error("body_{$lang}") is-invalid-label @enderror">{{ __("campaigns.fields.body_{$lang}") }}</label>
                        <textarea name="body_{{ $lang }}" dir="{{ $dir }}" rows="3" maxlength="240"
                                  class="form-control @error("body_{$lang}") is-invalid @enderror" required>{{ old("body_{$lang}") }}</textarea>
                        <x-field-error field="body_{{ $lang }}" />
                    </div>
                @endforeach
                <div class="col-12">
                    <label class="form-label @error('url') is-invalid-label @enderror">{{ __('campaigns.fields.url') }}</label>
                    <input type="text" name="url" dir="ltr" maxlength="255" placeholder="/menu"
                           class="form-control @error('url') is-invalid @enderror" value="{{ old('url') }}">
                    <div class="form-text">{{ __('campaigns.fields.url_hint') }}</div>
                    <x-field-error field="url" />
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('campaigns.preview') }}</button>
                    <a href="{{ route('admin.push-campaigns.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                        {{ __('Cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
