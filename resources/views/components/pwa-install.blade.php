{{-- Mobile install banner --}}
<div class="pwa-banner d-lg-none" id="pwaBanner" role="dialog"
     aria-labelledby="pwaBannerTitle" hidden>
    <img src="/icons/icon-192.png" alt="" class="pwa-banner-icon" width="48" height="48">
    <div class="pwa-banner-text">
        <strong id="pwaBannerTitle">{{ __('pwa.banner_title') }}</strong>
        <span>{{ __('pwa.banner_text') }}</span>
    </div>
    <button type="button" class="btn btn-gold btn-sm rounded-pill px-3 fw-bold" data-pwa-install-action>
        {{ __('pwa.install_now') }}
    </button>
    <button type="button" class="pwa-banner-close" data-pwa-dismiss aria-label="{{ __('pwa.dismiss') }}">&times;</button>
</div>

{{-- iOS has no install prompt: explain the Share → Add to Home Screen steps --}}
<div class="modal fade" id="pwaIosModal" tabindex="-1" aria-labelledby="pwaIosTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pwa-ios-modal">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="pwaIosTitle">{{ __('pwa.ios_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('pwa.close') }}"></button>
            </div>
            <div class="modal-body">
                <ol class="pwa-ios-steps">
                    <li>
                        <span class="pwa-ios-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>
                        </span>
                        {{ __('pwa.ios_step1') }}
                    </li>
                    <li>
                        <span class="pwa-ios-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>
                        </span>
                        {{ __('pwa.ios_step2') }}
                    </li>
                    <li>
                        <span class="pwa-ios-step-icon" aria-hidden="true">✓</span>
                        {{ __('pwa.ios_step3') }}
                    </li>
                </ol>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-gold rounded-pill px-4 w-100" data-bs-dismiss="modal">
                    {{ __('pwa.got_it') }}
                </button>
            </div>
        </div>
    </div>
</div>
