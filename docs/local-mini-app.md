# Local PrintLab / Telegram Mini App

This branch includes the changes from PR #12. It is not a production deployment.

## Docker Desktop (macOS/Linux)

Run from repository root:
```sh
cp -n .env.docker .env
LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) docker compose up -d --build
docker compose ps
docker compose logs -f app
```
Once app is healthy, seed once: `docker compose exec app php artisan db:seed`.
An existing .env is never replaced. For an existing checkout, manually set CONSTRUCTOR_V2_ENABLED=true, REDESIGN_V2_ENABLED=true, TELEGRAM_MINI_APP_ENABLED=true and AI_IMAGE_DRIVER=fake. Run `docker compose restart app` after configuration edits. APP_KEY is only generated if blank. The stack never drops databases or runs demo seeders automatically.

- http://localhost:8000/app (automatic local demo login, opens dedicated mobile shell at /ru/mini-app?screen=home)
- Mini App tabs: Home, Catalog, Studio, Orders, Profile. Dedicated editor URLs under /ru/mini-app/studio/{slug} and /ru/mini-app/ai-studio/{slug} reuse Canvas/AI logic but always render the mobile layout (even on a desktop browser). Variant/side and AI handoff stay in Mini App; order success returns to Orders. Public website stays separate.
- http://localhost:8000/ru/mini-app (localized entry)
- http://localhost:8000/ru/constructor/v2/classic-t-shirt
- http://localhost:8000/ru/ai-studio/classic-t-shirt
- http://localhost:8000/admin (admin@printlab.test / password after explicit demo seed)
- MySQL: localhost:3307; Redis: localhost:6380
- Optional database UI: `docker compose --profile tools up -d adminer`, http://localhost:8081; system MySQL, server mysql, database/user/password printlab.

Frontend assets are served by Laravel; after frontend edits run `docker compose exec app npm run build`. No Vite dev-server or public/hot is required. Stop with `docker compose down` (keeps volumes).
Use separate dev database/credentials; never expose Adminer, MySQL, Redis, or the debug app publicly. For real Telegram testing, use a private HTTPS staging environment or a protected HTTPS tunnel to app port, APP_DEBUG=false, non-demo admin credentials, and a dedicated test bot. Configure the test bot's Main Mini App or menu button URL in BotFather as https://YOUR-HTTPS-HOST/ru/mini-app. Set APP_URL to that HTTPS origin, TELEGRAM_BOT_TOKEN to the test bot token, TELEGRAM_MINI_APP_ENABLED=true; keep secrets out of Git. Restart the app. Local browser demo automatically signs in a dedicated customer (miniapp-demo@printlab.test) without Telegram, only when APP_ENV=local, TELEGRAM_MINI_APP_DEV_MODE=true (enabled in .env.docker; add explicitly to an existing .env), TELEGRAM_AUTH_DRIVER=fake and hostname is loopback. It uses real local MySQL, unlike Watch Ticket's in-memory browser demo. Use a separate browser profile for Filament because login changes the shared Laravel session. For any HTTPS tunnel set TELEGRAM_MINI_APP_DEV_MODE=false, and use a real test bot. External hosts and production require signed Telegram initData for Mini App login. Existing browser login is unchanged. No production BotFather changes were made.

## Checks
```sh
docker compose config --quiet
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=TelegramMiniAppTest
docker compose exec app npm run build
```

Manual: open in iOS/Android Telegram, verify account identity, create text/image, drag, pinch/rotate, undo/redo, change orientation, switch side, reload, select AI variant, submit order, verify both side exports. Compare desktop with mobile at same print positions. Old drafts lacked logical canvas dimensions: migration estimates source size from first viewport; this cannot exactly restore drafts originally created at a different size. New drafts persist canvasSize=600. Existing PNG print export remains raster; physical DPI and production-quality preflight need separate work. Saved designs in account, background removal, templates, AI editing, and 3D preview are not included.

Runtime checks pending: Docker daemon unavailable in authoring environment.
