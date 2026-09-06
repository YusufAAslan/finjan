@extends('layouts.app')

@section('title', __('Coffee Club'))

@push('styles')
{{-- ═══════════════════════════════════════════════════════════════════════════
     Membership page — scoped styles (step roadmap + reward cards + layout)
     Tier card base styles live in app.scss (.tier-card)
════════════════════════════════════════════════════════════════════════════ --}}
<style>
/* ── Page header gradient ─────────────────────────────────────── */
.membership-header {
    background: linear-gradient(135deg, var(--fg-dark) 0%, var(--fg-blue) 60%, #2B4FBE 100%);
    padding: 4.5rem 0 3.5rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.membership-header::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='%23C9A84C' fill-opacity='0.05'%3E%3Cpath d='M40 0L49.28 14.4H66.56L55.64 25.6L60.92 40L46.6 34.4L40 46.4L33.4 34.4L19.08 40L24.36 25.6L13.44 14.4H30.72L40 0zM40 80L49.28 65.6H66.56L55.64 54.4L60.92 40L46.6 45.6L40 33.6L33.4 45.6L19.08 40L24.36 54.4L13.44 65.6H30.72L40 80z'/%3E%3C/g%3E%3C/svg%3E");
    background-repeat: repeat;
    pointer-events: none;
}

/* ── Steps Roadmap ────────────────────────────────────────────── */
.steps-roadmap-outer {
    position: relative;
}

/* Gold dotted connecting line — desktop only, behind the step nodes */
@media (min-width: 768px) {
    .steps-roadmap-outer::before {
        content: '';
        position: absolute;
        /* Center of the step-node-wrap (44px tall) from the column top.
           Bootstrap g-4 gutter adds 0 to the first row top (negative margin trick),
           so the card top aligns with the outer wrapper top.              */
        top: 22px;
        left: calc(100% / 6);   /* center of col 1 of 3 */
        right: calc(100% / 6);  /* center of col 3 of 3 */
        height: 2px;
        z-index: 0;
        background: repeating-linear-gradient(
            to right,
            var(--fg-gold) 0,
            var(--fg-gold) 9px,
            transparent 9px,
            transparent 20px
        );
        opacity: 0.65;
    }
    /* RTL: same visual result — line is symmetric */
    html[dir="rtl"] .steps-roadmap-outer::before {
        background: repeating-linear-gradient(
            to left,
            var(--fg-gold) 0,
            var(--fg-gold) 9px,
            transparent 9px,
            transparent 20px
        );
    }
}

/* Mobile vertical connector (between stacked steps) */
@media (max-width: 767.98px) {
    .col-step:not(:last-child)::after {
        content: '';
        display: block;
        width: 2px;
        height: 28px;
        background: repeating-linear-gradient(
            to bottom,
            var(--fg-gold) 0,
            var(--fg-gold) 6px,
            transparent 6px,
            transparent 12px
        );
        margin: 0 auto;
        opacity: 0.55;
    }
}

/* ── Step Card ────────────────────────────────────────────────── */
.step-card {
    background: #fff;
    border-radius: 1.25rem;
    padding: 0 1.75rem 1.75rem;
    height: 100%;
    box-shadow: 0 4px 24px rgba(30, 58, 138, 0.08);
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    text-align: center;
    position: relative;
}
.step-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(30, 58, 138, 0.16);
}

/* Step node wrap — fixed 44px height keeps the connector line perfectly aligned */
.step-node-wrap {
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1; /* sits above the connector line */
}

.step-node {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--fg-blue), #2B4FBE);
    color: var(--fg-cream);
    font-size: 1rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 16px rgba(30, 58, 138, 0.30);
    border: 2px solid rgba(201, 168, 76, 0.45);
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.step-card:hover .step-node {
    background: linear-gradient(135deg, var(--fg-gold), #E2C06E);
    color: var(--fg-dark);
    border-color: rgba(255, 255, 255, 0.5);
    box-shadow: 0 6px 20px rgba(201, 168, 76, 0.45);
}

.step-body { padding-top: 1.25rem; }

.step-emoji {
    font-size: 2.6rem;
    line-height: 1;
    margin-bottom: 0.85rem;
    display: block;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.12));
}

.step-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--fg-blue);
    margin-bottom: 0.5rem;
}

.step-desc {
    font-size: 0.875rem;
    color: #6b7280;
    line-height: 1.7;
    margin: 0;
}

/* ── Tier grid layout — centre the gold card visually ─────────── */
.tier-grid {
    align-items: center; /* vertically centres the slightly-larger gold card */
}

/* ── Reward Cards ─────────────────────────────────────────────── */
.reward-card {
    background: #fff;
    border-radius: 1.25rem;
    padding: 1.6rem 1.4rem;
    text-align: center;
    box-shadow: 0 4px 24px rgba(30, 58, 138, 0.08);
    height: 100%;
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid transparent;
}
.reward-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(30, 58, 138, 0.16);
    border-color: rgba(201, 168, 76, 0.30);
}
.reward-emoji {
    font-size: 2.4rem;
    display: block;
    margin-bottom: 0.75rem;
}
.reward-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--fg-blue);
    margin-bottom: 0.5rem;
}
.reward-desc {
    font-size: 0.82rem;
    color: #6b7280;
    line-height: 1.65;
    margin-bottom: 1rem;
}
.reward-pts-badge {
    display: inline-block;
    background: linear-gradient(135deg, var(--fg-blue), #2B4FBE);
    color: var(--fg-cream);
    font-size: 0.78rem;
    font-weight: 700;
    padding: 0.28rem 0.9rem;
    border-radius: 50px;
    letter-spacing: 0.03em;
}
</style>
@endpush

@section('content')

{{-- ════════════════════════════════════════════════════════════════
     Page Header
════════════════════════════════════════════════════════════════ --}}
<div class="membership-header">
    <div class="container" style="position:relative;z-index:2;">
        <span class="hero-badge">{{ __('Coffee Club') }}</span>
        <h1 style="font-size:clamp(2rem,5vw,3.2rem);font-weight:800;color:var(--fg-cream);
                   margin-top:.75rem;margin-bottom:.5rem;">
            {{ __('club.title') }}
        </h1>
        <p style="color:rgba(247,244,235,.65);font-size:1rem;max-width:520px;margin:0 auto;">
            {{ __('club.subtitle') }}
        </p>
    </div>
</div>

<div class="container py-5">

    {{-- ════════════════════════════════════════════════════════════
         How It Works — Interactive Roadmap
    ════════════════════════════════════════════════════════════ --}}
    <div class="text-center mb-5">
        <h2 class="section-title mx-auto">
            {{ app()->getLocale() === 'ar' ? 'كيف يعمل النظام؟' : 'How It Works' }}
        </h2>
        <p class="section-subtitle mx-auto mt-3" style="max-width:480px;">
            {{ app()->getLocale() === 'ar'
                ? 'ثلاث خطوات بسيطة تفصلك عن عالم مكافآت فنجان'
                : 'Three simple steps between you and a world of Finjan rewards' }}
        </p>
    </div>

    @php
    $steps = app()->getLocale() === 'ar'
        ? [['🔑', 'سجّل حسابك',     'أنشئ حساباً مجانياً واحصل على بطاقتك الرقمية'],
           ['☕', 'اطلب وتمتع',      'كل طلب يمنحك نقاطاً تُضاف تلقائياً لرصيدك'],
           ['🎁', 'استبدل مكافآتك', 'اختر من قائمة المكافآت الحصرية التي تناسبك']]
        : [['🔑', 'Create Account', 'Sign up for free and get your digital membership card'],
           ['☕', 'Order & Enjoy',   'Every order earns points automatically added to your balance'],
           ['🎁', 'Redeem Rewards', 'Choose from our exclusive rewards catalog']];
    @endphp

    {{-- Outer wrapper carries the gold dotted connector line via ::before --}}
    <div class="steps-roadmap-outer mb-5" style="margin-bottom:4rem;">
        <div class="row g-4">
            @foreach($steps as $i => $step)
            <div class="col-md-4 d-flex flex-column col-step">
                <div class="step-card flex-fill">
                    {{-- Fixed-height node area — keeps the connector line centred --}}
                    <div class="step-node-wrap">
                        <div class="step-node" aria-hidden="true">{{ $i + 1 }}</div>
                    </div>
                    <div class="step-body">
                        <span class="step-emoji" aria-hidden="true">{{ $step[0] }}</span>
                        <h5 class="step-title">{{ $step[1] }}</h5>
                        <p class="step-desc">{{ $step[2] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════════
         Membership Tiers
    ════════════════════════════════════════════════════════════ --}}
    <div class="text-center mb-5">
        <h2 class="section-title mx-auto">
            {{ app()->getLocale() === 'ar' ? 'مستويات العضوية' : 'Membership Tiers' }}
        </h2>
        <p class="section-subtitle mx-auto mt-3" style="max-width:500px;">
            {{ app()->getLocale() === 'ar'
                ? 'كلما تسوقت أكثر، ارتقيت أعلى وحصدت مكافآت أرقى'
                : 'The more you shop, the higher you climb — and the richer your rewards' }}
        </p>
    </div>

    <div class="row g-4 mb-5 tier-grid">

        {{-- ── Bronze (0 – 499 pts) ──────────────────────────────── --}}
        <div class="col-md-4">
            <div class="tier-card tier-bronze">
                <div class="tier-icon">🥉</div>
                <div class="tier-name">{{ __('club.tier_bronze') }}</div>
                <div class="tier-pts">
                    {{ app()->getLocale() === 'ar' ? '0 – 499 نقطة' : '0 – 499 pts' }}
                </div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>

        {{-- ── Silver (500 – 1499 pts) ───────────────────────────── --}}
        <div class="col-md-4">
            <div class="tier-card tier-silver">
                <div class="tier-icon">🥈</div>
                <div class="tier-name">{{ __('club.tier_silver') }}</div>
                <div class="tier-pts">
                    {{ app()->getLocale() === 'ar' ? '500 – 1499 نقطة' : '500 – 1499 pts' }}
                </div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_free_drink') }}</li>
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>

        {{-- ── Gold (1500+ pts) — featured, pulsing badge ────────── --}}
        <div class="col-md-4">
            <div class="tier-card tier-gold">
                <span class="tier-popular">
                    {{ app()->getLocale() === 'ar' ? 'الأكثر شعبية' : 'Most Popular' }}
                </span>
                <div class="tier-icon">🥇</div>
                <div class="tier-name">{{ __('club.tier_gold') }}</div>
                <div class="tier-pts">
                    {{ app()->getLocale() === 'ar' ? '1500+ نقطة' : '1500+ pts' }}
                </div>
                <ul class="tier-perks">
                    <li>{{ __('club.perk_free_drink') }}</li>
                    <li>{{ __('club.perk_discount') }}</li>
                    <li>{{ __('club.perk_early_access') }}</li>
                    <li>{{ __('club.perk_birthday') }}</li>
                </ul>
            </div>
        </div>

    </div>

    {{-- ════════════════════════════════════════════════════════════
         Rewards Catalog
    ════════════════════════════════════════════════════════════ --}}
    @if($rewards->count())
    <div class="text-center mb-5 mt-5">
        <h2 class="section-title mx-auto">{{ __('Rewards') }}</h2>
        <p class="section-subtitle mx-auto mt-3" style="max-width:460px;">
            {{ app()->getLocale() === 'ar'
                ? 'استبدل نقاطك بمكافآت حصرية مختارة بعناية لك'
                : 'Redeem your points for handpicked exclusive rewards' }}
        </p>
    </div>
    <div class="row g-4">
        @foreach($rewards as $reward)
        <div class="col-sm-6 col-lg-3">
            <div class="reward-card">
                <span class="reward-emoji" aria-hidden="true">🎁</span>
                <div class="reward-name">{{ $reward->name }}</div>
                <p class="reward-desc">{{ $reward->description }}</p>
                <span class="reward-pts-badge">
                    {{ number_format($reward->points_required) }} {{ __('points') }}
                </span>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════
         CTA — guests only
    ════════════════════════════════════════════════════════════ --}}
    @guest
    <div class="text-center mt-5 pt-4">
        <h3 style="font-weight:700;color:var(--fg-blue);">
            {{ app()->getLocale() === 'ar' ? 'انضم إلى نادي فنجان الآن!' : 'Join Finjan Club Today!' }}
        </h3>
        <p class="text-muted mt-2 mb-4" style="font-size:1rem;">
            {{ app()->getLocale() === 'ar'
                ? 'التسجيل مجاني تماماً ويستغرق دقيقة واحدة فقط.'
                : 'Registration is completely free and takes only one minute.' }}
        </p>
        <a href="{{ route('register') }}"
           class="btn btn-brand btn-lg rounded-pill"
           style="padding-inline:2.5rem;">
            {{ __('Join Now') }}
        </a>
    </div>
    @endguest

</div>

@endsection
