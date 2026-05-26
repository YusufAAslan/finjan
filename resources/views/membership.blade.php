@extends('layouts.app')

@section('title', __('Coffee Club'))

@section('content')

{{-- Page Header --}}
<div style="background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));
            padding:4rem 0 3rem;text-align:center;">
    <span class="hero-badge">{{ __('Coffee Club') }}</span>
    <h1 style="font-size:clamp(2rem,5vw,3.2rem);font-weight:800;color:var(--fg-cream);
               margin-top:.75rem;margin-bottom:.5rem;">
        {{ __('club.title') }}
    </h1>
    <p style="color:rgba(247,244,235,.65);font-size:1rem;max-width:520px;margin:0 auto;">
        {{ __('club.subtitle') }}
    </p>
</div>

<div class="container py-5">

    {{-- ── How it works ── --}}
    <div class="text-center mb-5">
        <h2 class="section-title mx-auto">
            {{ app()->getLocale() === 'ar' ? 'كيف يعمل النظام؟' : 'How It Works' }}
        </h2>
    </div>

    <div class="row g-4 mb-6" style="margin-bottom:4rem;">
        @php
        $steps = app()->getLocale() === 'ar'
            ? [['🔑','سجّل حسابك','أنشئ حساباً مجانياً واحصل على بطاقتك الرقمية'],
               ['☕','اطلب وتمتع','كل طلب يمنحك نقاطاً تُضاف تلقائياً لرصيدك'],
               ['🎁','استبدل مكافآتك','اختر من قائمة المكافآت الحصرية التي تناسبك']]
            : [['🔑','Create Account','Sign up for free and get your digital membership card'],
               ['☕','Order & Enjoy','Every order earns points automatically added to your balance'],
               ['🎁','Redeem Rewards','Choose from our exclusive rewards catalog']];
        @endphp
        @foreach($steps as $i => $step)
        <div class="col-md-4 text-center">
            <div class="p-4" style="background:#fff;border-radius:1.25rem;box-shadow:var(--fg-shadow);height:100%;">
                <div style="font-size:2.8rem;margin-bottom:1rem;">{{ $step[0] }}</div>
                <div style="width:32px;height:32px;border-radius:50%;background:var(--fg-blue);
                             color:var(--fg-cream);font-size:.85rem;font-weight:800;
                             display:inline-flex;align-items:center;justify-content:center;margin-bottom:.75rem;">
                    {{ $i + 1 }}
                </div>
                <h5 style="font-weight:700;color:var(--fg-blue);">{{ $step[1] }}</h5>
                <p style="font-size:.88rem;color:#6b7280;line-height:1.7;margin:0;">{{ $step[2] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Membership Tiers ── --}}
    <div class="text-center mb-5">
        <h2 class="section-title mx-auto">
            {{ app()->getLocale() === 'ar' ? 'مستويات العضوية' : 'Membership Tiers' }}
        </h2>
    </div>

    <div class="row g-4 mb-5">
        {{-- Bronze --}}
        <div class="col-md-4">
            <div class="tier-card tier-bronze">
                <div class="tier-icon">🥉</div>
                <div class="tier-name">{{ __('club.tier_bronze') }}</div>
                <div class="tier-pts">{{ app()->getLocale() === 'ar' ? '0 – 499 نقطة' : '0 – 499 pts' }}</div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>
        {{-- Silver --}}
        <div class="col-md-4">
            <div class="tier-card tier-silver">
                <div class="tier-icon">🥈</div>
                <div class="tier-name">{{ __('club.tier_silver') }}</div>
                <div class="tier-pts">{{ app()->getLocale() === 'ar' ? '500 – 1499 نقطة' : '500 – 1499 pts' }}</div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_free_drink') }}</li>
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>
        {{-- Gold --}}
        <div class="col-md-4">
            <div class="tier-card tier-gold">
                <span class="tier-popular">{{ app()->getLocale() === 'ar' ? 'الأكثر شعبية' : 'Most Popular' }}</span>
                <div class="tier-icon">🥇</div>
                <div class="tier-name">{{ __('club.tier_gold') }}</div>
                <div class="tier-pts">{{ app()->getLocale() === 'ar' ? '1500+ نقطة' : '1500+ pts' }}</div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_free_drink') }}</li>
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_early_access') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- ── Rewards Catalog ── --}}
    @if($rewards->count())
    <div class="text-center mb-5 mt-5">
        <h2 class="section-title mx-auto">{{ __('Rewards') }}</h2>
    </div>
    <div class="row g-4">
        @foreach($rewards as $reward)
        <div class="col-sm-6 col-lg-3">
            <div style="background:#fff;border-radius:1.25rem;padding:1.5rem;
                         text-align:center;box-shadow:var(--fg-shadow);height:100%;
                         transition:all .25s ease;"
                 onmouseenter="this.style.transform='translateY(-5px)'"
                 onmouseleave="this.style.transform='translateY(0)'">
                <div style="font-size:2.4rem;margin-bottom:.75rem;">🎁</div>
                <h6 style="font-weight:700;color:var(--fg-blue);">{{ $reward->name }}</h6>
                <p style="font-size:.82rem;color:#6b7280;margin-bottom:1rem;line-height:1.6;">
                    {{ $reward->description }}
                </p>
                <div style="background:var(--fg-blue);color:var(--fg-cream);font-size:.8rem;
                             font-weight:700;padding:.3rem .9rem;border-radius:50px;display:inline-block;">
                    {{ number_format($reward->points_required) }} {{ __('points') }}
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ── CTA ── --}}
    @guest
    <div class="text-center mt-6" style="margin-top:4rem;">
        <h3 style="font-weight:700;color:var(--fg-blue);">
            {{ app()->getLocale() === 'ar' ? 'انضم إلى نادي فنجان الآن!' : 'Join Fingan Club Today!' }}
        </h3>
        <p class="text-muted mt-2 mb-4">
            {{ app()->getLocale() === 'ar'
                ? 'التسجيل مجاني تماماً ويستغرق دقيقة واحدة فقط.'
                : 'Registration is completely free and takes only one minute.' }}
        </p>
        <a href="{{ route('register') }}" class="btn btn-brand btn-lg rounded-pill px-6" style="padding-inline:2.5rem;">
            {{ __('Join Now') }}
        </a>
    </div>
    @endguest
</div>

@endsection
