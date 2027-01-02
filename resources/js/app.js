// ─────────────────────────────────────────────────────────────────────────────
// Fingan – Main JS entry point
// Imports: Bootstrap 5 + jQuery (global)
// ─────────────────────────────────────────────────────────────────────────────

// Self-hosted fonts (no render-blocking request to Google). Only the subsets the site uses.
import '@fontsource/cairo/arabic-400.css';
import '@fontsource/cairo/arabic-600.css';
import '@fontsource/cairo/arabic-700.css';
import '@fontsource/cairo/latin-400.css';
import '@fontsource/cairo/latin-600.css';
import '@fontsource/cairo/latin-700.css';
import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-600.css';

import * as bootstrap from 'bootstrap';
import $ from 'jquery';
import { initPwaInstall } from './pwa-install';
import { initPushNotifications } from './push-notifications';
import { initMenuAssistant } from './menu-assistant';
import { initCupReading } from './cup-reading';

// Make jQuery available globally (for inline scripts and Blade templates)
window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

$(function () {

    // ── Auto-dismiss flash alerts after 5 seconds ─────────────────────────────
    setTimeout(function () {
        $('.alert-auto-dismiss').fadeOut('slow', function () { $(this).remove(); });
    }, 5000);

    // ── Product tabs on Menu page (data-tab-filter) ───────────────────────────
    // Filter logic (show/hide by category slug) is intentionally untouched.
    // Enhancement: newly revealed cards animate in with a staggered entrance.
    $(document).on('click', '[data-tab-filter]', function () {
        const target = $(this).data('tab-filter');
        $('[data-tab-filter]').removeClass('active btn-brand').addClass('btn-outline-brand');
        $(this).removeClass('btn-outline-brand').addClass('active btn-brand');

        // Determine which items to reveal (same logic as before)
        let $toShow;
        if (target === 'all') {
            $toShow = $('.product-item').show();
        } else {
            $('.product-item').hide();
            $toShow = $(`.product-item[data-category="${target}"]`).show();
        }

        // Staggered cardFadeScaleIn: remove then re-add .tab-enter per item
        $toShow.removeClass('tab-enter').each(function (i) {
            const $el = $(this);
            // Force reflow so removing + re-adding the class re-triggers CSS animation
            void $el[0].offsetWidth;
            $el.css('animation-delay', (i * 0.055) + 's').addClass('tab-enter');
        });
    });

    // ── Admin sidebar toggle (mobile) ─────────────────────────────────────────
    $('#sidebarToggle').on('click', function () {
        $('#adminSidebar').toggleClass('open');
        $('#sidebarOverlay').toggleClass('active');
    });

    $('#sidebarOverlay').on('click', function () {
        $('#adminSidebar').removeClass('open');
        $(this).removeClass('active');
    });

    // ── Delete confirmation modal (admin tables) ──────────────────────────────
    $(document).on('click', '[data-confirm-delete]', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');
        // Use Bootstrap modal for confirmation
        const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
        $('#deleteConfirmBtn').off('click').on('click', function () {
            modal.hide();
            form[0].submit();
        });
        modal.show();
    });

    // ── Shop: add to cart without leaving the menu ────────────────────────────
    function showCartToast(message, isError) {
        const $toast = $('<div class="cart-toast"></div>')
            .toggleClass('error', !!isError)
            .text(message)
            .appendTo(document.body);
        setTimeout(function () { $toast.addClass('show'); }, 10);
        setTimeout(function () { $toast.removeClass('show'); setTimeout(function () { $toast.remove(); }, 300); }, 2500);
    }

    $(document).on('submit', 'form[data-add-to-cart]', function (e) {
        e.preventDefault();
        const form = this;
        const $btn = $(form).find('button[type=submit]').prop('disabled', true);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            body: new FormData(form),
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (r) {
                if (typeof r.data.count === 'number') {
                    $('[data-cart-count]').text(r.data.count).toggleClass('d-none', r.data.count < 1);
                }
                const message = r.data.message
                    || (r.data.errors && Object.values(r.data.errors)[0][0])
                    || '';
                showCartToast(message, !r.ok);
            })
            .catch(function () { form.submit(); }) // network hiccup: fall back to a normal post
            .finally(function () { $btn.prop('disabled', false); });
    });

    // Changing a cart quantity submits the form straight away.
    $(document).on('change', 'input[data-autosubmit]', function () {
        $(this).closest('form').trigger('submit');
    });

    // ── Animate stat counters on admin dashboard ──────────────────────────────
    $('.stat-value[data-count]').each(function () {
        const $el  = $(this);
        const end  = parseInt($el.data('count'), 10);
        const dur  = 1000;
        const step = Math.ceil(end / (dur / 16));
        let current = 0;

        const timer = setInterval(function () {
            current = Math.min(current + step, end);
            $el.text(current.toLocaleString());
            if (current >= end) clearInterval(timer);
        }, 16);
    });

    // ── Product image preview before upload ───────────────────────────────────
    $(document).on('change', '#productImage', function () {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            $('#imagePreview').attr('src', e.target.result).removeClass('d-none');
        };
        reader.readAsDataURL(file);
    });

    // ── Show / hide password (x-password-input) ───────────────────────────────
    $(document).on('click', '[data-password-toggle]', function () {
        const input = this.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.setAttribute('aria-pressed', String(show));
        this.setAttribute('aria-label', show ? this.dataset.labelHide : this.dataset.labelShow);
    });

    // ── Admin points adjustment form – live balance preview ───────────────────
    $(document).on('input', '#pointsInput', function () {
        const op      = $('input[name="operation"]:checked').val();
        const current = parseInt($('#currentBalance').val() || 0, 10);
        const delta   = parseInt($(this).val() || 0, 10);
        const preview = op === 'add' ? current + delta : current - delta;
        $('#balancePreview').text(Math.max(preview, 0));
    });

    $(document).on('change', 'input[name="operation"]', function () {
        $('#pointsInput').trigger('input');
    });

    // ── Smooth scroll for anchor links ────────────────────────────────────────
    $('a[href^="#"]').on('click', function (e) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').animate({ scrollTop: target.offset().top - 80 }, 450);
        }
    });

    // ── Navbar active link highlighting ───────────────────────────────────────
    const path = window.location.pathname;
    $('.navbar-fingan .nav-link').each(function () {
        if ($(this).attr('href') === path) $(this).addClass('active');
    });

});

// Persist UI language for the static offline page only. Not private data.
try {
    const locale = document.documentElement.lang;
    if (locale === 'ar' || locale === 'en') {
        localStorage.setItem('finjan-lang', locale);
    }
} catch (e) {
    // Ignore private-mode / storage errors.
}

initPwaInstall();
initPushNotifications();
initMenuAssistant();
initCupReading();

// Production builds only — avoids stale Vite HMR caches during local development.
if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
