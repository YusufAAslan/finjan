@props(['title', 'subtitle' => null])

<div class="auth-shell">
    <div class="w-100" style="max-width:440px;">
        <div class="text-center mb-4">
            <a href="{{ route('home') }}" class="auth-brand"><x-brand-mark />{{ __('Finjan') }}</a>
            <p class="auth-tagline">{{ __('hero.tagline') }}</p>
        </div>

        <div class="auth-card">
            <h4 class="auth-title">{{ $title }}</h4>
            @if($subtitle)
                <p class="text-muted mb-4" style="font-size:.85rem;">{{ $subtitle }}</p>
            @endif

            @if(session('status'))
                <div class="alert alert-success py-2 small" role="status">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>
