import $ from 'jquery';

const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

// Server text is escaped first; only then are URLs and newlines turned into markup.
const format = (s) => escapeHtml(s)
    .replace(/https?:\/\/[^\s<&]+(?:&#38;[^\s<&]+)*/g, (url) => {
        const external = !url.startsWith(window.location.origin);
        return `<a href="${url}"${external ? ' target="_blank" rel="noopener"' : ''}>${url}</a>`;
    })
    .replace(/\n/g, '<br>');

export function initChat() {
    const $root = $('[data-chat]');
    if (!$root.length) return;

    const $fab = $root.find('.chat-fab');
    const $panel = $root.find('.chat-panel');
    const $log = $root.find('.chat-log');
    const $input = $root.find('.chat-form input');
    let started = false;
    let busy = false;

    const add = (kind, html) => {
        $log.append(`<div class="chat-msg chat-${kind}">${html}</div>`).scrollTop($log[0].scrollHeight);
    };

    const send = (data, echo) => {
        if (busy) return;
        busy = true;
        if (echo) add('user', escapeHtml(echo));
        add('typing', '<span></span><span></span><span></span>');

        $.ajax({
            url: $root.data('url'),
            method: 'POST',
            data,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        }).done((reply) => {
            add('bot', format(reply.text));
            if (reply.buttons.length) {
                add('chips', reply.buttons.map((b) => `<button type="button" class="chat-chip" data-action="${escapeHtml(b.id)}">${escapeHtml(b.label)}</button>`).join(''));
            }
        }).fail(() => {
            add('bot', escapeHtml($root.data('error')));
        }).always(() => {
            $log.find('.chat-typing').remove();
            busy = false;
        });
    };

    const toggle = (open) => {
        $panel.prop('hidden', !open);
        $fab.attr('aria-expanded', String(open));
        if (!open) return $fab.trigger('focus');

        $input.trigger('focus');
        if (!started) {
            started = true;
            send({ action: 'welcome' });
        }
    };

    $root.on('click', '[data-chat-toggle]', () => toggle($panel.prop('hidden')));
    $root.on('click', '.chat-chip', function () { send({ action: this.dataset.action }, this.textContent); });
    $root.on('submit', '.chat-form', (e) => {
        e.preventDefault();
        const text = $input.val().trim();
        if (!text || busy) return;
        $input.val('');
        send({ message: text }, text);
    });
    $(document).on('keydown', (e) => {
        if (e.key === 'Escape' && !$panel.prop('hidden')) toggle(false);
    });
}
