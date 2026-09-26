// ─────────────────────────────────────────────────────────────────────────────
// PWA install UX
//  - Chrome / Edge / Android: native prompt via beforeinstallprompt
//  - iOS: no prompt API exists, so show "Share → Add to Home Screen" steps
//  - Already installed (standalone): every trigger stays hidden
// ─────────────────────────────────────────────────────────────────────────────

import { Modal } from 'bootstrap';

const DISMISS_KEY = 'finjan-pwa-dismissed-at';
const DISMISS_DAYS = 14;
const BANNER_DELAY_MS = 4000;

const root = document.documentElement;

function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function isIos() {
    const ua = window.navigator.userAgent;
    // iPadOS 13+ reports itself as a Mac with touch support.
    return /iphone|ipad|ipod/i.test(ua)
        || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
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

function banner() {
    return document.getElementById('pwaBanner');
}

function showBanner() {
    const el = banner();
    if (!el || recentlyDismissed() || isStandalone()) {
        return;
    }

    el.hidden = false;
    document.body.classList.add('has-pwa-banner');
    requestAnimationFrame(() => el.classList.add('is-visible'));
}

function hideBanner() {
    const el = banner();
    if (!el) {
        return;
    }

    el.classList.remove('is-visible');
    document.body.classList.remove('has-pwa-banner');
    setTimeout(() => { el.hidden = true; }, 350);
}

function markInstalled() {
    root.classList.remove('pwa-can-install');
    root.classList.add('pwa-installed');
    window.__finjanInstallPrompt = null;
    hideBanner();
}

async function install() {
    const prompt = window.__finjanInstallPrompt;

    if (prompt) {
        hideBanner();
        prompt.prompt();
        const { outcome } = await prompt.userChoice;
        // A prompt event can only be used once.
        window.__finjanInstallPrompt = null;
        root.classList.remove('pwa-can-install');

        if (outcome === 'accepted') {
            markInstalled();
        } else {
            rememberDismissal();
        }
        return;
    }

    if (isIos()) {
        hideBanner();
        const modalEl = document.getElementById('pwaIosModal');
        if (modalEl) {
            Modal.getOrCreateInstance(modalEl).show();
        }
    }
}

export function initPwaInstall() {
    if (isStandalone()) {
        root.classList.add('pwa-installed');
        return;
    }

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-pwa-install-action]')) {
            event.preventDefault();
            install();
            return;
        }

        if (event.target.closest('[data-pwa-dismiss]')) {
            rememberDismissal();
            hideBanner();
        }
    });

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        window.__finjanInstallPrompt = event;
        root.classList.add('pwa-can-install');
        setTimeout(showBanner, BANNER_DELAY_MS);
    });

    window.addEventListener('appinstalled', markInstalled);

    if (window.__finjanInstallPrompt) {
        setTimeout(showBanner, BANNER_DELAY_MS);
    } else if (isIos()) {
        root.classList.add('pwa-can-install');
        setTimeout(showBanner, BANNER_DELAY_MS);
    }
}
