@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'validation-summary']) }} role="alert">
        <div class="validation-summary__icon" aria-hidden="true">⚠</div>
        <div>
            <strong>{{ __('validation.summary_title') }}</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
