// ─────────────────────────────────────────────────────────────────────────────
// Web Push opt-in for members (card: x-push-optin, worker: public/sw.js)
//  - The permission prompt is only requested from a click on [data-push-enable]
//  - "denied" is final: no button is shown, only the browser-settings hint
//  - A browser subscription that is not one of this member's rows (e.g. left
//    by another account on a shared device) is dropped, never silently moved
// ─────────────────────────────────────────────────────────────────────────────

const DISMISS_KEY = 'finjan-push-dismissed-at';
const DISMISS_DAYS = 14;
const LOGOUT_CLEANUP_TIMEOUT_MS = 1500;

function isSupported() {
    // public/sw.js is only registered in production builds (see app.js).
    return import.meta.env.PROD
        && window.isSecureContext
        && 'serviceWorker' in navigator
        && 'PushManager' in window
        && 'Notification' in window;
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function request(method, url, body, extra = {}) {
    return fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(body),
        ...extra,
    });
}

function urlBase64ToUint8Array(value) {
    const base64 = (value + '='.repeat((4 - (value.length % 4)) % 4))
        .replace(/-/g, '+')
        .replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
}

async function sha256Hex(text) {
    const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));
    return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

function contentEncoding() {
    const supported = PushManager.supportedContentEncodings || ['aesgcm'];
    return supported.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm';
}

function recentlyDismissed() {
    try {
        const at = Number(localStorage.getItem(DISMISS_KEY));
        return at > 0 && Date.now() - at < DISMISS_DAYS * 24 * 60 * 60 * 1000;
    } catch (e) {
        return false;
    }
}

function rememberDismissal() {
    try {
        localStorage.setItem(DISMISS_KEY, String(Date.now()));
    } catch (e) {
        // Ignore private-mode / storage errors.
    }
}

async function currentSubscription() {
    const registration = await navigator.serviceWorker.ready;
    return registration.pushManager.getSubscription();
}

function initCard(card) {
    const ownHashes = new Set(JSON.parse(card.dataset.endpointHashes || '[]'));
    const errorEl = card.querySelector('[data-push-error]');

    const show = (state) => {
        card.querySelectorAll('[data-push-state]').forEach((el) => {
            el.hidden = el.dataset.pushState !== state;
        });
        card.hidden = false;
    };

    const setBusy = (busy) => {
        card.querySelectorAll('button').forEach((button) => { button.disabled = busy; });
    };

    const fail = () => {
        errorEl.hidden = false;
    };

    async function refresh() {
        if (!isSupported()) {
            show('unsupported');
            return;
        }

        if (Notification.permission === 'denied') {
            show('denied');
            return;
        }

        let subscription = await currentSubscription();

        if (subscription && !ownHashes.has(await sha256Hex(subscription.endpoint))) {
            await subscription.unsubscribe().catch(() => {});
            subscription = null;
        }

        if (subscription && Notification.permission === 'granted') {
            show('enabled');
        } else if (recentlyDismissed()) {
            card.hidden = true;
        } else {
            show('prompt');
        }
    }

    async function enable() {
        errorEl.hidden = true;
        setBusy(true);

        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                await refresh();
                return;
            }

            const registration = await navigator.serviceWorker.ready;
            // Start clean so a changed VAPID key never blocks subscribe().
            await (await registration.pushManager.getSubscription())?.unsubscribe();

            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(card.dataset.vapidPublicKey),
            });

            const response = await request('POST', card.dataset.subscribeUrl, {
                ...subscription.toJSON(),
                contentEncoding: contentEncoding(),
            });

            if (!response.ok) {
                await subscription.unsubscribe().catch(() => {});
                fail();
                return;
            }

            ownHashes.add(await sha256Hex(subscription.endpoint));
            show('enabled');
        } catch (e) {
            fail();
        } finally {
            setBusy(false);
        }
    }

    async function disable() {
        errorEl.hidden = true;
        setBusy(true);

        try {
            const subscription = await currentSubscription();
            if (subscription) {
                const response = await request('DELETE', card.dataset.unsubscribeUrl, { endpoint: subscription.endpoint });
                if (!response.ok) {
                    fail();
                    return;
                }
                ownHashes.delete(await sha256Hex(subscription.endpoint));
                await subscription.unsubscribe();
            }
            show('prompt');
        } catch (e) {
            fail();
        } finally {
            setBusy(false);
        }
    }

    card.addEventListener('click', (event) => {
        if (event.target.closest('[data-push-enable]')) {
            enable();
        } else if (event.target.closest('[data-push-disable]')) {
            disable();
        } else if (event.target.closest('[data-push-dismiss]')) {
            rememberDismissal();
            card.hidden = true;
        }
    });

    refresh().catch(() => show('unsupported'));
}

// Remove this browser's subscription before logging out, without ever blocking logout.
function initLogoutCleanup() {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-push-logout]');
        if (!form || form.dataset.pushCleaned || !isSupported() || !form.dataset.pushUnsubscribeUrl) {
            return;
        }

        event.preventDefault();
        form.dataset.pushCleaned = '1';

        const cleanup = (async () => {
            const registration = await navigator.serviceWorker.getRegistration();
            const subscription = await registration?.pushManager.getSubscription();
            if (!subscription) {
                return;
            }
            await request('DELETE', form.dataset.pushUnsubscribeUrl, { endpoint: subscription.endpoint }, { keepalive: true })
                .catch(() => {});
            await subscription.unsubscribe();
        })().catch(() => {});

        const timeout = new Promise((resolve) => setTimeout(resolve, LOGOUT_CLEANUP_TIMEOUT_MS));
        Promise.race([cleanup, timeout]).then(() => form.submit());
    });
}

export function initPushNotifications() {
    initLogoutCleanup();

    const card = document.getElementById('pushOptin');
    if (card) {
        initCard(card);
    }
}
