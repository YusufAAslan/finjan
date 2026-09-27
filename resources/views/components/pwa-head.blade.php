<meta name="theme-color" content="#1E3A8A">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ __('Finjan') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" type="image/png" sizes="32x32" href="/icons/favicon-32.png">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
{{-- Chrome can fire beforeinstallprompt before the deferred Vite module runs. --}}
<script>
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.__finjanInstallPrompt = e;
        document.documentElement.classList.add('pwa-can-install');
    });
</script>
