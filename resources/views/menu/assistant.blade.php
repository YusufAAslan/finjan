{{-- "Ask Finjan" AI menu assistant (app/AI/MenuAssistant). --}}
<button type="button" class="btn btn-gold rounded-pill shadow menu-assistant-toggle"
        data-bs-toggle="offcanvas" data-bs-target="#menu-assistant" aria-controls="menu-assistant"
        aria-label="{{ __('assistant.open') }}">
    <span aria-hidden="true">☕</span> {{ __('assistant.title') }}
</button>

<div class="offcanvas offcanvas-end menu-assistant" tabindex="-1" id="menu-assistant"
     aria-labelledby="menu-assistant-title"
     data-endpoint="{{ route('menu.assistant') }}"
     data-cart-endpoint="{{ route('cart.add') }}"
     data-cart-add-label="{{ __('shop.menu.add') }}"
     data-thinking="{{ __('assistant.thinking') }}"
     data-suggested="{{ __('assistant.suggested') }}"
     data-error="{{ __('assistant.error') }}"
     data-too-many="{{ __('assistant.too_many') }}">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold" id="menu-assistant-title">☕ {{ __('assistant.title') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('pwa.close') }}"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div class="menu-assistant-log flex-grow-1 overflow-auto mb-3" aria-live="polite">
            <div class="menu-assistant-msg bot">{{ __('assistant.intro') }}</div>
        </div>
        <form class="menu-assistant-form d-flex gap-2" novalidate>
            <input type="text" name="question" class="form-control rounded-pill" required minlength="2" maxlength="300"
                   autocomplete="off" placeholder="{{ __('assistant.placeholder') }}" aria-label="{{ __('assistant.placeholder') }}">
            <button type="submit" class="btn btn-brand rounded-pill px-3">{{ __('assistant.send') }}</button>
        </form>
        <small class="text-muted mt-2">{{ __('assistant.disclaimer') }}</small>
    </div>
</div>
