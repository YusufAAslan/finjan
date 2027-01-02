// ─────────────────────────────────────────────────────────────────────────────
// "The Cup's Secret" (resources/views/cup-reading.blade.php): photo upload and share card.
// After a successful reading the page reloads, and Blade renders the answer.
// ─────────────────────────────────────────────────────────────────────────────

const PHOTO_SIZE = 1024;
const WAITING_MS = 2600;

const toBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
    canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('empty canvas'))), type, quality);
});

// Shrinks on the phone: a faster upload, upright, and without the photo's location data.
async function shrink(file) {
    const url = URL.createObjectURL(file);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();

        const scale = Math.min(1, PHOTO_SIZE / Math.max(img.naturalWidth, img.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
        canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);

        return await toBlob(canvas, 'image/jpeg', 0.85);
    } finally {
        URL.revokeObjectURL(url);
    }
}

// crypto.randomUUID() is missing on plain http and in older browsers.
function uuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}

function initForm(form) {
    const input = form.querySelector('#cup-photo');
    const button = form.querySelector('button[type="submit"]');
    const preview = form.querySelector('[data-cup-preview]');
    const status = form.querySelector('[data-cup-status]');
    const waiting = JSON.parse(form.dataset.waiting);
    let photo = null;
    let key = null;

    const say = (text, isError = false) => {
        status.textContent = text;
        status.classList.toggle('text-danger', isError);
    };

    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;

        button.disabled = true;
        photo = null;
        try {
            photo = await shrink(file);
        } catch {
            say(form.dataset.badPhoto, true);
            return;
        }

        key = uuid();
        URL.revokeObjectURL(preview.src);
        preview.src = URL.createObjectURL(photo);
        preview.hidden = false;
        form.querySelector('[data-cup-choose]').textContent = form.dataset.change;
        say('');
        button.disabled = false;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!photo || button.disabled) return;

        const body = new FormData(form);
        body.append('idempotency_key', key);
        body.append('photo', photo, 'cup.jpg');

        button.disabled = input.disabled = true;
        form.classList.add('is-reading');
        let step = 0;
        say(waiting[0]);
        const timer = setInterval(() => say(waiting[++step % waiting.length]), WAITING_MS);

        let message = form.dataset.error;
        try {
            const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body });
            if (response.ok) {
                window.location.reload();
                return;
            }
            const data = await response.json().catch(() => ({}));
            if (response.status === 429) message = form.dataset.tooMany;
            else if ([401, 419].includes(response.status)) message = form.dataset.expired; // the session ended
            else if ([409, 422, 503].includes(response.status) && data.message) message = data.message;
            // The server answered, so the next try is a new request. After a lost connection the key
            // stays the same, and the server returns the reading it already paid for.
            if (response.status !== 409 && response.status !== 429) key = uuid();
            if (response.status === 422) photo = null; // not a readable cup: wait for another photo
        } catch {
            // Lost connection: keep the key and the default message.
        }

        clearInterval(timer);
        form.classList.remove('is-reading');
        input.disabled = false;
        button.disabled = !photo;
        say(message, true);
    });
}

function wrap(ctx, text, width) {
    const lines = [''];
    text.split(/\s+/).forEach((word) => {
        const line = `${lines[lines.length - 1]} ${word}`.trim();
        if (ctx.measureText(line).width > width) lines.push(word);
        else lines[lines.length - 1] = line;
    });

    return lines;
}

// A 1080 × 1350 picture for stories and chats.
async function drawCard(result) {
    // A canvas does not wait for web fonts, and the page may not have used these weights yet.
    // If a font cannot load, the card is still drawn with the system font.
    const sample = result.textContent + result.dataset.label;
    await Promise.allSettled([400, 700].map((weight) => document.fonts.load(`${weight} 40px Cairo`, sample)));
    const css = getComputedStyle(document.documentElement);
    const color = (name) => css.getPropertyValue(`--fg-${name}`).trim();
    const canvas = document.createElement('canvas');
    canvas.width = 1080;
    canvas.height = 1350;
    const ctx = canvas.getContext('2d');

    const background = ctx.createLinearGradient(0, 0, 1080, 1350);
    background.addColorStop(0, color('dark'));
    background.addColorStop(1, color('blue'));
    ctx.fillStyle = background;
    ctx.fillRect(0, 0, 1080, 1350);
    ctx.strokeStyle = color('gold');
    ctx.lineWidth = 4;
    ctx.strokeRect(40, 40, 1000, 1270);

    ctx.textAlign = 'center';
    ctx.direction = document.documentElement.dir;
    // Shrinks the text until it fits the height, so a long reading never reaches the footer.
    const write = (text, y, size, name, weight = 700, height = Infinity) => {
        let lines;
        for (;; size -= 2) {
            ctx.font = `${weight} ${size}px Cairo, sans-serif`;
            lines = wrap(ctx, text, 860);
            if (lines.length * size * 1.6 <= height || size <= 20) break;
        }
        ctx.fillStyle = color(name);
        lines.forEach((line, i) => ctx.fillText(line, 540, y + i * size * 1.6));

        return y + lines.length * size * 1.6;
    };

    write('☕', 200, 110, 'gold');
    write(result.dataset.label, 300, 44, 'gold');
    const y = write(result.querySelector('[data-cup-title]').textContent, 430, 72, 'cream', 700, 240);
    write(result.querySelector('[data-cup-text]').textContent, y + 20, 42, 'cream', 400, 1120 - y);
    write(`${result.dataset.brand} · ${window.location.host}`, 1180, 38, 'gold');
    write(result.dataset.note, 1240, 24, 'cream-dark', 400);

    return new File([await toBlob(canvas, 'image/png')], 'finjan-cup.png', { type: 'image/png' });
}

function initShare(result) {
    // Drawn in advance: Safari only opens the share sheet straight after a tap.
    const card = drawCard(result);

    result.querySelector('[data-cup-share]').addEventListener('click', async () => {
        const file = await card;
        if (navigator.canShare?.({ files: [file] })) {
            await navigator.share({ files: [file] }).catch(() => {}); // closing the share sheet is fine
            return;
        }
        const link = document.createElement('a');
        link.href = URL.createObjectURL(file);
        link.download = file.name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });
}

export function initCupReading() {
    const form = document.getElementById('cup-form');
    const result = document.getElementById('cup-result');
    if (form) initForm(form);
    if (result) initShare(result);
}
