@props(['src', 'alt', 'mobile' => null, 'priority' => false, 'mirrorRtl' => false])

<picture @class(['hero-slide-bg', 'hero-slide-bg--mirror-rtl' => $mirrorRtl])>
    @if($mobile)
        <source media="(max-width: 767.98px)" srcset="{{ $mobile }}">
    @endif
    <img src="{{ $src }}" alt="{{ $alt }}" decoding="async" fetchpriority="{{ $priority ? 'high' : 'low' }}">
</picture>
