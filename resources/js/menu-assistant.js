// ─────────────────────────────────────────────────────────────────────────────
// "Ask Finjan" AI menu assistant (resources/views/menu/assistant.blade.php).
// Model output is always inserted as text (textContent), never as HTML.
// ─────────────────────────────────────────────────────────────────────────────

export function initMenuAssistant() {
    const panel = document.getElementById('menu-assistant');
    if (!panel) return;

    const form = panel.querySelector('.menu-assistant-form');
    const input = form.querySelector('input[name="question"]');
    const button = form.querySelector('button[type="submit"]');
    const log = panel.querySelector('.menu-assistant-log');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const scrollDown = () => { log.scrollTop = log.scrollHeight; };

    const addMessage = (text, ...classes) => {
        const el = document.createElement('div');
        el.classList.add('menu-assistant-msg', ...classes);
        el.textContent = text;
        log.appendChild(el);
        scrollDown();
        return el;
    };

    const addProducts = (products) => {
        if (!Array.isArray(products) || products.length === 0) return;

        const list = document.createElement('div');
        list.className = 'menu-assistant-products';

        const heading = document.createElement('div');
        heading.className = 'menu-assistant-products-title';
        heading.textContent = panel.dataset.suggested;
        list.appendChild(heading);

        products.forEach((product) => {
            const item = document.createElement('div');
            item.className = 'menu-assistant-product';

            const img = document.createElement('img');
            img.src = product.image_url;
            img.alt = '';
            img.loading = 'lazy';
            img.addEventListener('error', () => img.remove());

            const name = document.createElement('span');
            name.className = 'menu-assistant-product-name';
            name.textContent = product.name;

            const price = document.createElement('small');
            price.textContent = product.price_label;

            item.append(img, name, price);
            list.appendChild(item);
        });

        log.appendChild(list);
        scrollDown();
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const question = input.value.trim();
        if (question.length < 2 || button.disabled) return;

        addMessage(question, 'user');
        input.value = '';
        button.disabled = true;
        const pending = addMessage(panel.dataset.thinking, 'bot', 'pending');

        try {
            const response = await fetch(panel.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ question }),
            });
            const data = await response.json().catch(() => ({}));
            pending.remove();

            if (response.ok) {
                addMessage(data.reply, 'bot');
                addProducts(data.products);
            } else if (response.status === 429) {
                addMessage(panel.dataset.tooMany, 'bot', 'error');
            } else {
                addMessage(data.message || panel.dataset.error, 'bot', 'error');
            }
        } catch {
            pending.remove();
            addMessage(panel.dataset.error, 'bot', 'error');
        } finally {
            button.disabled = false;
            input.focus();
        }
    });
}
