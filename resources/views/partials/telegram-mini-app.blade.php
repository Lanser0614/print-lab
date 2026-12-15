@if(config('services.telegram.mini_app_enabled'))
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const app = window.Telegram?.WebApp;
    if (!app?.initData) return;
    app.ready();
    app.expand();
    const syncViewport = () => {
        const safe = app.contentSafeAreaInset || {};
        document.documentElement.style.setProperty('--telegram-safe-bottom', (safe.bottom || 0) + 'px');
    };
    syncViewport();
    app.onEvent?.('contentSafeAreaChanged', syncViewport);
    app.onEvent?.('viewportChanged', syncViewport);
});
</script>
@endif
