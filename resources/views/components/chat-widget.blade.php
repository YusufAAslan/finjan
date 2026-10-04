<div class="chat-widget" data-chat data-url="{{ route('chat') }}" data-error="{{ __('bot.error') }}">
    <button type="button" class="chat-fab" data-chat-toggle aria-controls="chatPanel" aria-expanded="false" aria-label="{{ __('bot.widget.open') }}">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-5A8 8 0 1 1 21 12Z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/></svg>
    </button>

    <section class="chat-panel" id="chatPanel" role="dialog" aria-labelledby="chatTitle" hidden>
        <header class="chat-header">
            <strong id="chatTitle">☕ {{ __('bot.widget.title') }}</strong>
            <button type="button" class="chat-close" data-chat-toggle aria-label="{{ __('bot.widget.close') }}">&times;</button>
        </header>
        <div class="chat-log" aria-live="polite"></div>
        <form class="chat-form" autocomplete="off">
            <input type="text" name="message" maxlength="500" required placeholder="{{ __('bot.widget.placeholder') }}" aria-label="{{ __('bot.widget.placeholder') }}">
            <button type="submit" class="btn btn-gold chat-send" aria-label="{{ __('bot.widget.send') }}">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>
    </section>
</div>
