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
            if (!Number.isInteger(product.id)) return;

            const card = document.createElement('div');
            card.className = 'menu-assistant-product-card';

            const item = document.createElement('div');
            item.className = 'menu-assistant-product';

            const img = document.createElement('img');
            if (typeof product.image_url === 'string') img.src = product.image_url;
            img.alt = '';
            img.loading = 'lazy';
            img.addEventListener('error', () => img.remove());

            const name = document.createElement('span');
            name.className = 'menu-assistant-product-name';
            name.textContent = product.name;

            const price = document.createElement('small');
            price.textContent = product.price_label;

            item.append(img, name, price);
            card.appendChild(item);

            if (typeof panel.dataset.cartEndpoint === 'string' && panel.dataset.cartEndpoint !== '') {
                const addForm = document.createElement('form');
                addForm.method = 'POST';
                addForm.action = panel.dataset.cartEndpoint;
                addForm.dataset.addToCart = '';
                addForm.className = 'menu-assistant-product-action';

                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = csrf;

                const productId = document.createElement('input');
                productId.type = 'hidden';
                productId.name = 'product_id';
                productId.value = String(product.id);

                const addButton = document.createElement('button');
                addButton.type = 'submit';
                addButton.className = 'btn btn-gold btn-sm rounded-pill';
                addButton.textContent = panel.dataset.cartAddLabel;

                addForm.append(token, productId, addButton);
                card.appendChild(addForm);
            }

            list.appendChild(card);
        });

        log.appendChild(list);
        scrollDown();
    };

    const addFollowUps = (questions) => {
        if (!Array.isArray(questions) || questions.length === 0) return;

        const suggestions = document.createElement('div');
        suggestions.className = 'menu-assistant-followups';

        questions.forEach((question) => {
            if (typeof question !== 'string' || question.trim() === '') return;

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-outline-brand btn-sm rounded-pill';
            button.textContent = question;
            button.addEventListener('click', () => {
                input.value = question;
                form.requestSubmit();
            });
            suggestions.appendChild(button);
        });

        if (suggestions.childElementCount > 0) {
            log.appendChild(suggestions);
            scrollDown();
        }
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
                addFollowUps(data.follow_ups);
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
