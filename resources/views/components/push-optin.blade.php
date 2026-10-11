@php
    $publicKey = config('services.webpush.vapid.public_key');
@endphp

@if($publicKey && auth()->user()?->isMember())
{{-- Hidden until resources/js/push-notifications.js decides which state applies. --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;" id="pushOptin" hidden
     data-vapid-public-key="{{ $publicKey }}"
     data-subscribe-url="{{ route('member.push-subscriptions.store') }}"
     data-unsubscribe-url="{{ route('member.push-subscriptions.destroy') }}"
     data-endpoint-hashes='@json(auth()->user()->pushSubscriptions()->pluck('endpoint_hash'))'>
    <div class="card-body p-4">
        <div class="d-flex align-items-start gap-3">
            <div style="font-size:1.6rem;flex-shrink:0;" aria-hidden="true">🔔</div>
            <div class="flex-grow-1">
                <p class="fw-700 mb-1" style="color:var(--fg-blue);">{{ __('push.consent.title') }}</p>

                <div data-push-state="prompt" hidden>
                    <p class="text-muted mb-3" style="font-size:.85rem;">{{ __('push.consent.body') }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-brand rounded-pill px-3" data-push-enable>
                            {{ __('push.consent.enable') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-push-dismiss>
                            {{ __('push.consent.dismiss') }}
                        </button>
                    </div>
                </div>

                <div data-push-state="enabled" hidden>
                    <p class="text-success mb-3" style="font-size:.85rem;">{{ __('push.status.enabled') }}</p>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-push-disable>
                        {{ __('push.status.turn_off') }}
                    </button>
                </div>

                <p class="text-muted mb-0" style="font-size:.85rem;" data-push-state="denied" hidden>
                    {{ __('push.status.denied') }}
                </p>

                <p class="text-muted mb-0" style="font-size:.85rem;" data-push-state="unsupported" hidden>
                    {{ __('push.status.unsupported') }}
                </p>

                <p class="text-danger mt-2 mb-0" style="font-size:.8rem;" data-push-error hidden role="alert">
                    {{ __('push.error') }}
                </p>
            </div>
        </div>
    </div>
</div>
@endif
