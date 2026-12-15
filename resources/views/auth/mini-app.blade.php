<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>PrintLab</title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 24px; background: #f5f5f5; color: #18181b; font: 16px system-ui, sans-serif; }
        main { width: min(100%, 380px); background: white; padding: 28px; border-radius: 20px; text-align: center; }
        h1 { color: #e30613; margin: 0 0 16px; }
        a, button { display: block; width: 100%; margin-top: 12px; padding: 14px; border: 0; border-radius: 12px; background: #e30613; color: white; font: inherit; text-decoration: none; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
<main>
    <h1>PrintLab</h1>
    <p id="miniAppStatus" role="status" aria-live="polite">{{ __('site.mini_app_loading') }}</p>
    <button type="button" id="miniAppRetry" hidden>{{ __('site.mini_app_retry') }}</button>
    <a id="miniAppBrowser" href="{{ route('catalog.index') }}" hidden>{{ __('site.nav_catalog') }}</a>
</main>
<script>
const app = window.Telegram?.WebApp;
const localDemo = @json($localDemo) && ['localhost', '127.0.0.1', '[::1]'].includes(window.location.hostname);
const status = document.getElementById('miniAppStatus');
const retry = document.getElementById('miniAppRetry');
const browser = document.getElementById('miniAppBrowser');
async function loginMiniApp() {
    const useDemo = !app?.initData && localDemo;
    if (!app?.initData && !useDemo) {
        status.textContent = @json(__('site.mini_app_browser'));
        browser.hidden = false;
        return;
    }
    retry.hidden = true;
    status.textContent = @json(__('site.mini_app_loading'));
    try {
        const response = await fetch(useDemo ? @json(route('auth.telegram.mini-app.demo')) : @json(route('auth.telegram.mini-app')), {
            method: 'POST', credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
            body: JSON.stringify(useDemo ? {} : {init_data: app.initData}),
        });
        if (!response.ok) throw new Error('login failed');
        const data = await response.json();
        window.location.replace(data.redirect_to);
    } catch (_) {
        status.textContent = @json(__('site.mini_app_auth_error'));
        retry.hidden = false;
    }
}
app?.ready();
app?.expand();
retry.addEventListener('click', loginMiniApp);
loginMiniApp();
</script>
</body>
</html>
