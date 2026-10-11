@extends('layouts.member')

@section('title', __('Dashboard'))

@section('content')

{{-- ── Loyalty Card ──────────────────────────────────────────────────────── --}}
<div class="member-loyalty-card mb-4">
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
            <div style="font-size:.75rem;font-weight:600;color:rgba(247,244,235,.5);
                         text-transform:uppercase;letter-spacing:.1em;margin-bottom:.35rem;">
                {{ __('Finjan') }} &bull; {{ __('Member Card') }}
            </div>
            <div class="card-number">{{ __('Member Card') }}</div>
            <div class="card-id">{{ $user->member_card_number ?? 'FNG-XXXXXXXX' }}</div>
        </div>
        <div class="text-end">
            <div class="points-big">{{ number_format($user->points_balance) }}</div>
            <div class="points-lbl">{{ __('Points Balance') }}</div>
        </div>
    </div>
    <div class="d-flex align-items-center justify-content-between mt-3 pt-3"
         style="border-top:1px solid rgba(247,244,235,.15);">
        <div>
            <div style="font-size:.75rem;color:rgba(247,244,235,.5);">{{ __('Member Since') }}</div>
            <div style="font-size:.88rem;font-weight:600;color:var(--fg-cream);">
                {{ $user->created_at->format('M Y') }}
            </div>
        </div>
        {{-- Tier badge --}}
        @php
        $tier = $user->points_balance >= 1500 ? 'gold'
              : ($user->points_balance >= 500 ? 'silver' : 'bronze');
        $tierEmoji = $tier === 'gold' ? '🥇' : ($tier === 'silver' ? '🥈' : '🥉');
        $tierLabel = app()->getLocale() === 'ar'
            ? ($tier === 'gold' ? 'ذهبي' : ($tier === 'silver' ? 'فضي' : 'برونزي'))
            : ucfirst($tier);
        @endphp
        <div class="text-end">
            <span style="background:rgba(201,168,76,.2);border:1px solid rgba(201,168,76,.4);
                          color:var(--fg-gold);font-size:.78rem;font-weight:700;
                          padding:.25rem .75rem;border-radius:50px;">
                {{ $tierEmoji }} {{ $tierLabel }}
            </span>
        </div>
    </div>
</div>

{{-- ── Checkout QR ───────────────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-4 text-center">
        <p class="fw-700 mb-1" style="color:var(--fg-blue);">{{ __('loyalty.qr.title') }}</p>
        <p class="text-muted mb-3" style="font-size:.8rem;">{{ __('loyalty.qr.hint') }}</p>
        <div style="display:inline-flex;background:#fff;padding:.75rem;border-radius:1rem;
                     border:2px solid var(--fg-cream-dark);">
            <img src="{{ route('member.qr') }}" id="memberQr" width="220" height="220"
                 alt="{{ __('loyalty.qr.title') }}">
        </div>
        <p class="text-muted mt-3 mb-0" style="font-size:.75rem;">
            {{ $user->member_card_number }} &bull; {{ __('loyalty.qr.refresh') }}
        </p>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const qr = document.getElementById('memberQr');
    const refresh = () => { qr.src = @json(route('member.qr')) + '?t=' + Date.now(); };
    setInterval(refresh, 120000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });
})();
</script>
@endpush

<x-push-optin />

{{-- ── Available Rewards ────────────────────────────────────────────────── --}}
@if($rewards->count())
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 py-3 px-4">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">🎁 {{ __('Rewards') }}</h6>
    </div>
    <div class="card-body p-3">
        <div class="row g-3">
            @foreach($rewards as $reward)
            <div class="col-sm-6">
                <div style="background:#f8f9ff;border-radius:.75rem;padding:1rem;
                             display:flex;align-items:center;gap:.75rem;">
                    <div style="font-size:1.8rem;flex-shrink:0;">🎁</div>
                    <div>
                        <div class="fw-700" style="font-size:.85rem;color:var(--fg-blue);">{{ $reward->name }}</div>
                        <div style="font-size:.72rem;color:#6b7280;margin-top:2px;">
                            {{ number_format($reward->points_required) }} {{ __('points') }}
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ── Recent Points History ─────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">📋 {{ __('Points History') }}</h6>
        <a href="{{ route('member.points') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3"
           style="font-size:.75rem;">{{ __('View') }} {{ __('All') }}</a>
    </div>
    <div class="card-body p-0">
        @forelse($history as $entry)
        <div class="px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="fw-600" style="font-size:.85rem;">{{ $entry->description ?? __('Transaction') }}</div>
                    <div style="font-size:.73rem;color:#9ca3af;">
                        {{ $entry->created_at->format('d M Y, H:i') }}
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-700 {{ $entry->points > 0 ? 'text-success' : 'text-danger' }}"
                         style="font-size:.95rem;">
                        {{ $entry->points > 0 ? '+' : '' }}{{ number_format($entry->points) }}
                    </div>
                    <span class="badge badge-points {{ $entry->type }} rounded-pill px-2" style="font-size:.68rem;">
                        {{ __(ucfirst($entry->type)) }}
                    </span>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-5 text-muted">
            <div style="font-size:2rem;margin-bottom:.5rem;">⭐</div>
            {{ __('No records found') }}
        </div>
        @endforelse
    </div>
</div>

@endsection
