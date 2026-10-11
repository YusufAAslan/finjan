@extends('layouts.admin')

@section('title', __('campaigns.preview'))
@section('page_title', __('campaigns.preview'))

@section('content')
<div class="row g-4">
    @foreach(['ar' => 'rtl', 'en' => 'ltr'] as $lang => $dir)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:1rem;">
                <div class="card-body p-4" dir="{{ $dir }}">
                    <div class="text-muted mb-2" style="font-size:.75rem;">{{ __("campaigns.fields.title_{$lang}") }}</div>
                    <div class="d-flex gap-3 align-items-start p-3" style="background:#f8f9ff;border-radius:.75rem;">
                        <img src="/icons/icon-192.png" alt="" width="40" height="40" style="border-radius:.5rem;">
                        <div>
                            <div class="fw-700" style="font-size:.9rem;">{{ $campaign->{"title_{$lang}"} }}</div>
                            <div style="font-size:.85rem;color:#4b5563;">{{ $campaign->{"body_{$lang}"} }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm mt-4" style="border-radius:1rem;">
    <div class="card-body p-4">
        <p class="mb-1"><span class="text-muted">{{ __('campaigns.fields.url') }}:</span>
            <span dir="ltr">{{ $campaign->url ?? '/member' }}</span></p>
        <p class="mb-3"><span class="text-muted">{{ __('Status') }}:</span>
            {{ __('campaigns.status.' . $campaign->status) }}
            @if($campaign->recipients_count !== null)
                · {{ __('campaigns.recipients') }}: {{ $campaign->recipients_count }}
            @endif
            @if($campaign->sender)
                · {{ __('campaigns.sent_by') }}: {{ $campaign->sender->name }}
            @endif
        </p>

        @if($campaign->isDraft())
            @if(! $configured)
                <div class="alert alert-warning mb-0">{{ __('campaigns.messages.not_configured') }}</div>
            @elseif($audience['devices'] === 0)
                <div class="alert alert-info mb-0">{{ __('campaigns.messages.no_recipients') }}</div>
            @else
                <div class="alert alert-info">
                    <strong>{{ __('campaigns.audience') }}:</strong>
                    {{ __('campaigns.audience_text', ['members' => $audience['members'], 'devices' => $audience['devices']]) }}
                </div>
                <form method="POST" action="{{ route('admin.push-campaigns.send', $campaign) }}">
                    @csrf
                    <input type="hidden" name="expected_devices" value="{{ $audience['devices'] }}">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirmSend" required>
                        <label class="form-check-label" for="confirmSend">{{ __('campaigns.confirm') }}</label>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('campaigns.send') }}</button>
                        <a href="{{ route('admin.push-campaigns.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                            {{ __('Cancel') }}
                        </a>
                    </div>
                </form>
            @endif
        @endif
    </div>
</div>
@endsection
