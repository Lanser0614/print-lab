@php
    $colorLabel = static fn ($color) => match (strtolower((string) $color)) {
        'white' => __('site.editor_white'),
        'black' => __('site.editor_black'),
        default => $color,
    };
    $productName = $product->localizedName();
    $miniApp = config('services.telegram.mini_app_enabled') && (request()->routeIs('mini-app.editor') || request()->boolean('mini_app'));
    $miniAppBack = $miniApp ? route('mini-app.show', ['screen' => 'studio'], false) : route('home');
    $constructorConfig = [
        'product' => [
            'id' => $product->id,
            'name' => $productName,
            'slug' => $product->slug,
            'base_price' => $product->base_price,
        ],
        'variant' => [
            'id' => $variant->id,
            'color' => $variant->color,
            'size' => $variant->size,
            'mockup_front_url' => $variant->mockup_front_url,
            'mockup_back_url' => $variant->mockup_back_url,
            'price_modifier' => $variant->price_modifier,
        ],
        'variants' => $product->variants->map(fn ($item) => [
            'id' => $item->id,
            'color' => $item->color,
            'size' => $item->size,
            'label' => trim($item->color.($item->size ? ' / '.$item->size : '')),
            'mockup_front_url' => $item->mockup_front_url,
            'mockup_back_url' => $item->mockup_back_url,
            'price_modifier' => $item->price_modifier,
        ])->values(),
        'printArea' => [
            'side' => $side,
            'x' => $printArea->x,
            'y' => $printArea->y,
            'width' => $printArea->width,
            'height' => $printArea->height,
            'unit' => 'ratio',
        ],
        'printAreas' => $variant->printAreas->mapWithKeys(fn ($area) => [$area->side => [
            'side' => $area->side,
            'x' => $area->x,
            'y' => $area->y,
            'width' => $area->width,
            'height' => $area->height,
            'unit' => 'ratio',
        ]])->all(),
        'routes' => [
            'constructor' => $miniApp ? route('mini-app.editor', ['product' => $product], false) : route('constructor.v2', ['product' => $product]),
            'generatePrint' => url('/api/generated-prints'),
            'storeOrderRequest' => route('order-requests.store'),
            'success' => $miniApp ? route('mini-app.show', ['screen' => 'orders'], false) : route('home'),
            'drafts' => url('/api/design-drafts'),
            'login' => route('login'),
        ],
        'isAuthenticated' => auth()->check(),
        'draft' => isset($draft) && $draft ? [
            'id' => $draft->id,
            'sides' => $draft->sides,
        ] : null,
        'delivery' => [
            'city' => 'Tashkent',
            'center' => ['lat' => 41.2995, 'lng' => 69.2401],
            'zoom' => 12,
            'yandexMapsApiKey' => config('services.yandex_maps.api_key'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.gtm-head')
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#e30613">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="PrintLab">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title>{{ __('site.seo_constructor_title', ['product' => $productName]) }}</title>
<meta name="description" content="{{ __('site.seo_constructor_description', ['product' => $productName]) }}">
<meta name="robots" content="noindex, nofollow">
<meta property="og:title"       content="{{ __('site.seo_constructor_title', ['product' => $productName]) }}">
<meta property="og:description" content="{{ __('site.seo_constructor_description', ['product' => $productName]) }}">
<meta property="og:type"        content="website">
<meta property="og:site_name"   content="PrintLab">
<meta name="twitter:card"        content="summary">
<meta name="twitter:title"       content="{{ __('site.seo_constructor_title', ['product' => $productName]) }}">
<meta name="twitter:description" content="{{ __('site.seo_constructor_description', ['product' => $productName]) }}">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="icon" href="/icons/icon-192.png" type="image/png">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
@if (config('services.yandex_maps.api_key'))
<script src="https://api-maps.yandex.ru/2.1/?apikey={{ urlencode(config('services.yandex_maps.api_key')) }}&lang=ru_RU"></script>
@endif
<script>window.constructorConfig = {{ Illuminate\Support\Js::from($constructorConfig) }};</script>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg: #f0f2f5;
  --surface: #ffffff;
  --surface2: #f7f8fa;
  --border: #e2e5ea;
  --accent: #007aff;
  --accent2: #ff3b5c;
  --text: #1a1a2e;
  --muted: #8a8fa8;
  --dark: #1a1a2e;
}
body {
  font-family: 'DM Sans', sans-serif;
  background: var(--bg);
  color: var(--text);
  height: 100vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

/* SITE HEADER */
.site-header {
  background: #ffffff;
  border-bottom: 1px solid #e4e4e7;
  flex-shrink: 0;
}
.site-header-inner {
  max-width: 1280px;
  margin: 0 auto;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
}
.site-logo {
  color: #09090b;
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.03em;
  text-decoration: none;
}
.site-nav {
  display: flex;
  align-items: center;
  gap: 20px;
  font-size: 14px;
  font-weight: 500;
}
.site-nav a {
  color: #3f3f46;
  text-decoration: none;
}
.site-nav a:hover { color: #09090b; }

/* CONSTRUCTOR TOOLBAR */
.header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 18px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
  z-index: 10;
}
.logo { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 17px; letter-spacing: -0.5px; color: var(--dark); }
.logo span { color: var(--accent); }
.designer-product { display: flex; flex-direction: column; gap: 2px; min-width: 170px; }
.designer-product-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 16px; letter-spacing: -0.4px; color: var(--dark); }
.designer-product-meta { font-size: 12px; color: var(--muted); }
.header-center { display: flex; align-items: center; gap: 8px; }
.undo-btn {
  width: 34px; height: 34px; border-radius: 50%;
  background: var(--surface2); border: 1px solid var(--border);
  cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center;
  transition: all 0.15s; color: var(--text);
}
.undo-btn:hover { background: var(--border); }
.add-btn {
  width: 46px; height: 46px; border-radius: 50%;
  background: var(--accent); border: none;
  cursor: pointer; font-size: 26px; color: white;
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 4px 16px rgba(0,122,255,0.4);
  transition: transform 0.15s, box-shadow 0.15s;
}
.add-btn:hover { transform: scale(1.08); box-shadow: 0 6px 20px rgba(0,122,255,0.5); }
.header-right { display: flex; gap: 8px; }
.btn {
  padding: 8px 16px; border-radius: 8px; border: none;
  cursor: pointer; font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
  transition: all 0.15s;
}
.btn-ghost { background: var(--surface2); border: 1px solid var(--border); color: var(--text); }
.btn-ghost:hover { background: var(--border); }
.btn-primary { background: var(--accent); color: white; }
.btn-primary:hover { background: #0062cc; }

/* MAIN */
.workspace { display: flex; flex: 1; overflow: hidden; }

/* LEFT — shirt selector */
.panel-left {
  width: 110px;
  background: var(--surface);
  border-right: 1px solid var(--border);
  padding: 12px 8px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  overflow-y: auto;
  flex-shrink: 0;
}
.shirt-thumb {
  border-radius: 10px;
  border: 2px solid var(--border);
  cursor: pointer;
  overflow: hidden;
  transition: border-color 0.15s;
  aspect-ratio: 1;
  background: var(--surface2);
  display: flex; align-items: center; justify-content: center;
}
.shirt-thumb:hover { border-color: var(--accent); }
.shirt-thumb.active { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(0,122,255,0.2); }
.shirt-thumb img { width: 90%; height: 90%; object-fit: contain; }
.selector-section { margin-top: 8px; }
.selector-label { font-size: 10px; color: var(--muted); letter-spacing: 0.1em; text-transform: uppercase; text-align: center; margin-bottom: 6px; }
.side-select {
  width: 100%;
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: 8px 7px;
  font-size: 12px;
  font-family: 'DM Sans', sans-serif;
  outline: none;
}

/* CANVAS AREA */
.canvas-area {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #e8eaef;
  position: relative;
  overflow: hidden;
}
.canvas-wrap { position: relative; user-select: none; }
#mainCanvas { display: block; border-radius: 4px; }
.inline-text-editor {
  position: absolute;
  z-index: 80;
  min-width: 72px;
  min-height: 34px;
  padding: 4px 8px;
  border: 1.5px solid var(--accent);
  border-radius: 6px;
  outline: none;
  resize: none;
  overflow: hidden;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.14);
  text-align: center;
  line-height: 1.15;
  transform-origin: center center;
}

/* PRINT ZONE HINT */
.zone-hint {
  position: absolute;
  pointer-events: none;
  border: 2px dashed rgba(0,122,255,0.35);
  border-radius: 4px;
  background: rgba(0,122,255,0.04);
  transition: opacity 0.3s;
}
.zone-hint-label {
  position: absolute;
  top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  font-size: 11px; color: rgba(0,122,255,0.5);
  font-weight: 500; white-space: nowrap;
  pointer-events: none;
}

/* RIGHT PANEL */
.panel-right {
  width: 240px;
  background: var(--surface);
  border-left: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  overflow-y: auto;
}
.panel-section { padding: 14px; border-bottom: 1px solid var(--border); }
.panel-label { font-size: 10px; font-weight: 600; letter-spacing: 0.15em; text-transform: uppercase; color: var(--muted); margin-bottom: 10px; }
.field-group { margin-bottom: 10px; }
.field-label { font-size: 11px; color: var(--muted); margin-bottom: 4px; display: flex; justify-content: space-between; }
.field-val { color: var(--accent); font-weight: 500; }
input[type=text], select {
  width: 100%; background: var(--surface2); border: 1px solid var(--border);
  border-radius: 7px; color: var(--text); padding: 8px 10px; font-size: 13px;
  font-family: 'DM Sans', sans-serif; outline: none; transition: border-color 0.15s;
}
input:focus, select:focus { border-color: var(--accent); }
input[type=range] { width: 100%; accent-color: var(--accent); cursor: pointer; }
input[type=color] { width: 36px; height: 30px; border-radius: 6px; border: 1px solid var(--border); background: var(--surface2); cursor: pointer; padding: 2px; }
.color-row { display: flex; gap: 6px; align-items: center; }

/* TOOLS GRID */
.tools-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.tool-btn {
  padding: 10px 8px; background: var(--surface2); border: 1px solid var(--border);
  border-radius: 8px; cursor: pointer; font-size: 12px; font-family: 'DM Sans', sans-serif;
  color: var(--text); text-align: center; transition: all 0.15s; line-height: 1.4;
}
.tool-btn:hover { border-color: var(--accent); color: var(--accent); background: rgba(0,122,255,0.05); }
.tool-btn .ti { display: block; font-size: 18px; margin-bottom: 2px; }
.tool-btn-full { grid-column: 1/-1; }

/* LAYERS */
.layers-list { padding: 8px; display: flex; flex-direction: column; gap: 4px; }
.layer-item {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 10px; background: var(--surface2); border: 1.5px solid var(--border);
  border-radius: 8px; cursor: pointer; font-size: 12px; transition: all 0.15s;
}
.layer-item:hover { border-color: #c0d4ff; }
.layer-item.selected { border-color: var(--accent); background: rgba(0,122,255,0.06); }
.layer-icon { font-size: 15px; flex-shrink: 0; }
.layer-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text); }
.layer-del { background: none; border: none; color: var(--muted); cursor: pointer; font-size: 14px; transition: color 0.15s; padding: 2px 4px; }
.layer-del:hover { color: var(--accent2); }
.layers-empty { padding: 20px; text-align: center; color: var(--muted); font-size: 12px; line-height: 1.7; }

/* EXPORT */
.export-section { padding: 12px; display: flex; flex-direction: column; gap: 6px; margin-top: auto; border-top: 1px solid var(--border); }
.export-section .btn { width: 100%; text-align: center; font-size: 13px; }

/* ADD MENU */
.add-menu {
  position: fixed; top: 70px; left: 50%; transform: translateX(-50%);
  background: var(--surface); border: 1px solid var(--border); border-radius: 14px;
  box-shadow: 0 8px 40px rgba(0,0,0,0.15);
  padding: 16px; z-index: 100; display: none; min-width: 260px;
}
.add-menu.open { display: block; animation: popIn 0.18s cubic-bezier(0.22,1,0.36,1); }
@keyframes popIn { from { opacity:0; transform: translateX(-50%) scale(0.9); } to { opacity:1; transform: translateX(-50%) scale(1); } }
.add-menu-title { font-size: 11px; color: var(--muted); letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 10px; }
.add-menu-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
.add-menu-btn {
  padding: 12px 8px; background: var(--surface2); border: 1px solid var(--border);
  border-radius: 10px; cursor: pointer; font-family: 'DM Sans', sans-serif; font-size: 12px;
  color: var(--text); text-align: center; transition: all 0.15s;
}
.add-menu-btn:hover { border-color: var(--accent); color: var(--accent); }
.add-menu-btn .ami { display: block; font-size: 22px; margin-bottom: 4px; }

/* AI PRINT */
.ai-print-panel {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 10px;
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: 10px;
}
.ai-print-head { display: flex; justify-content: space-between; gap: 8px; align-items: center; }
.ai-print-title { font-size: 12px; font-weight: 700; color: var(--text); }
.ai-prompt-counter { font-size: 10px; color: var(--muted); white-space: nowrap; }
.ai-prompt-input {
  width: 100%;
  min-height: 76px;
  resize: vertical;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: 8px;
  font-family: 'DM Sans', sans-serif;
  font-size: 12px;
  line-height: 1.45;
  outline: none;
}
.ai-prompt-input:focus { border-color: var(--accent); }
.ai-reference-label {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 34px;
  padding: 8px;
  background: var(--surface);
  border: 1px dashed var(--border);
  border-radius: 8px;
  color: var(--muted);
  cursor: pointer;
  font-size: 11px;
  text-align: center;
}
.ai-reference-label:hover { border-color: var(--accent); color: var(--accent); }
.ai-reference-name { min-height: 14px; color: var(--muted); font-size: 10px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ai-reference-preview {
  display: none;
  align-items: center;
  gap: 8px;
  min-height: 46px;
  padding: 6px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
}
.ai-reference-preview.visible { display: flex; }
.ai-reference-preview img {
  width: 34px;
  height: 34px;
  border-radius: 6px;
  object-fit: cover;
  background: var(--surface2);
  border: 1px solid var(--border);
  flex-shrink: 0;
}
.ai-reference-preview span {
  min-width: 0;
  color: var(--muted);
  font-size: 10px;
  line-height: 1.3;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ai-print-message { min-height: 16px; color: var(--muted); font-size: 11px; line-height: 1.35; }
.ai-print-message.error { color: var(--accent2); }
.ai-print-message.success { color: #15803d; }
.ai-generate-btn:disabled { opacity: 0.55; cursor: not-allowed; }
.ai-studio-link {
  display: flex;
  justify-content: center;
  text-decoration: none;
  text-align: center;
}
.external-ai-panel {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding-top: 10px;
  border-top: 1px solid var(--border);
}
.external-ai-title { font-size: 12px; font-weight: 800; color: var(--text); }
.external-ai-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.external-ai-actions .btn { width: 100%; text-align: center; }
.external-ai-upload { grid-column: 1 / -1; cursor: pointer; }
.external-ai-prompt {
  display: none;
  width: 100%;
  min-height: 96px;
  resize: vertical;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: 8px;
  font-size: 11px;
  line-height: 1.45;
}
.external-ai-prompt.visible { display: block; }

/* TOAST */
.toast {
  position: fixed; bottom: 20px; left: 50%;
  transform: translateX(-50%) translateY(80px);
  background: var(--dark); color: white; padding: 10px 20px;
  border-radius: 10px; font-size: 13px; font-weight: 500;
  transition: transform 0.35s cubic-bezier(0.22,1,0.36,1);
  z-index: 1000; pointer-events: none; white-space: nowrap;
}
.toast.show { transform: translateX(-50%) translateY(0); }

/* ORDER DIALOG */
.order-dialog {
  position: fixed; inset: 0; z-index: 2000;
  display: none; align-items: center; justify-content: center;
  background: rgba(26,26,46,0.45);
}
.order-dialog.open { display: flex; }
.order-card {
  width: min(440px, calc(100vw - 24px));
  max-height: min(760px, calc(100dvh - 24px));
  overflow-y: auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  box-shadow: 0 18px 60px rgba(0,0,0,0.22);
  padding: 18px;
}
.order-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; margin-bottom: 12px; }
.order-field { margin-bottom: 10px; }
.order-field label { display: block; font-size: 11px; color: var(--muted); margin-bottom: 4px; }
.order-field input, .order-field textarea {
  width: 100%; background: var(--surface2); border: 1px solid var(--border);
  border-radius: 7px; color: var(--text); padding: 9px 10px; font-size: 13px;
  font-family: 'DM Sans', sans-serif; outline: none;
}
.order-field textarea { min-height: 88px; resize: vertical; }
.order-delivery-map {
  width: 100%;
  height: 220px;
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface2);
}
.order-delivery-tools {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}
.order-delivery-tools .btn {
  width: 100%;
  justify-content: center;
}
.order-delivery-hint {
  margin-top: 6px;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.35;
}
.order-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
.order-error { display: none; color: var(--accent2); font-size: 12px; line-height: 1.4; margin-top: 8px; }
.order-error.show { display: block; }

/* SCROLLBAR */
::-webkit-scrollbar { width: 3px; }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }

/* ─── MOBILE ────────────────────────────────────────────── */
.mobile-bottom-bar { display: none; }
.mobile-panel      { display: none; }
.mobile-ai-print-panel { display: none; }

@media {{ $miniApp ? 'all' : '(max-width: 980px)' }} {
  body { height: 100dvh; }

  /* Site header — hide nav to save space */
  .site-header-inner { padding: 10px 14px; }
  .site-nav { display: none; }

  /* Constructor toolbar — compact, single row */
  .header { padding: 8px 12px; flex-wrap: nowrap; gap: 8px; }
  .designer-product { flex: 1; min-width: 0; }
  .designer-product-title { font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .designer-product-meta { font-size: 10px; }
  .header-center { order: 0; width: auto; gap: 6px; }
  .add-btn { display: none; } /* replaced by mobile FAB */
  .undo-btn { width: 30px; height: 30px; font-size: 14px; }
  .header-right { display: none; } /* moved to bottom bar */

  /* Workspace — vertical stack */
  .workspace { flex-direction: column; }
  .panel-left { display: none; }
  .canvas-area { flex: 1; min-height: 0; }

  /* Right panel → bottom drawer */
  .panel-right {
    display: none;
    position: fixed;
    bottom: 56px; left: 0; right: 0;
    width: 100%;
    border-left: none;
    border-top: 1px solid var(--border);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -6px 30px rgba(0,0,0,0.13);
    max-height: 50vh;
    overflow-y: auto;
    z-index: 50;
    flex-direction: column;
    flex-shrink: 0;
  }
  .panel-right.mobile-open {
    display: flex;
    animation: slideUpPanel 0.22s cubic-bezier(0.22,1,0.36,1);
  }
  .panel-right::before {
    content: '';
    display: block;
    width: 36px; height: 4px;
    background: var(--border);
    border-radius: 2px;
    margin: 10px auto 4px;
    flex-shrink: 0;
  }
  .export-section { margin-top: 0; }

  /* Add menu — position above bottom bar */
  .add-menu { top: auto; bottom: 68px; }
  .add-menu.open { animation: popInBottom 0.18s cubic-bezier(0.22,1,0.36,1); }
  @keyframes popInBottom {
    from { opacity: 0; transform: translateX(-50%) scale(0.9); }
    to   { opacity: 1; transform: translateX(-50%) scale(1); }
  }
  @keyframes slideUpPanel {
    from { transform: translateY(30px); opacity: 0; }
    to   { transform: translateY(0);    opacity: 1; }
  }

  /* ── Mobile bottom bar ── */
  .mobile-bottom-bar {
    display: flex !important;
    height: 56px;
    background: var(--surface);
    border-top: 1px solid var(--border);
    align-items: center;
    padding: 0 8px;
    gap: 4px;
    flex-shrink: 0;
    z-index: 60;
  }
  .mobile-tab-btn {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    height: 46px;
    background: none;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 10px;
    font-family: 'DM Sans', sans-serif;
    color: var(--muted);
    transition: color 0.15s, background 0.15s;
  }
  .mobile-tab-btn .tab-icon { font-size: 18px; line-height: 1.2; }
  .mobile-tab-btn.active { color: var(--accent); background: rgba(0,122,255,0.08); }
  .mobile-tab-btn.mobile-ai-print-featured {
    color: #e30613;
    font-weight: 900;
  }
  .mobile-tab-btn.mobile-ai-print-featured.active {
    background: #fff1f2;
    color: #e30613;
  }
  .mobile-add-fab {
    width: 46px; height: 46px; flex: none;
    background: var(--accent); color: white;
    border: none; border-radius: 50%;
    font-size: 26px; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 14px rgba(0,122,255,0.4);
    transition: transform 0.15s, box-shadow 0.15s;
  }
  .mobile-add-fab:active { transform: scale(0.92); box-shadow: 0 2px 8px rgba(0,122,255,0.3); }
  .mobile-order-btn {
    flex: 1.4;
    height: 38px;
    background: var(--accent); color: white;
    border: none; border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px; font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
    white-space: nowrap;
  }
  .mobile-order-btn:active { background: #0062cc; }

  /* ── Mobile variants bottom sheet ── */
  .mobile-panel {
    display: none;
    position: fixed;
    bottom: 56px; left: 0; right: 0;
    background: var(--surface);
    border-top: 1px solid var(--border);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -6px 30px rgba(0,0,0,0.13);
    z-index: 50;
    max-height: 50vh;
    overflow-y: auto;
    padding: 10px 16px 24px;
  }
  .mobile-panel.mobile-open {
    display: block;
    animation: slideUpPanel 0.22s cubic-bezier(0.22,1,0.36,1);
  }
  .mobile-ai-print-panel.mobile-open {
    display: block;
  }
  .panel-handle {
    width: 36px; height: 4px;
    background: var(--border);
    border-radius: 2px;
    margin: 0 auto 14px;
  }
  .mobile-panel .selector-label {
    font-size: 10px; color: var(--muted);
    letter-spacing: 0.1em; text-transform: uppercase;
    margin-bottom: 8px; display: block;
  }
  .mobile-panel .side-select { width: 100%; margin-bottom: 14px; }
}

/* PrintLab constructor v2: marketplace redesign. Keeps v1 DOM/JS contract intact. */
body.constructor-v2 {
  --bg: #f4f4f4;
  --surface: #ffffff;
  --surface2: #fafafa;
  --border: #e5e5e5;
  --accent: #e30613;
  --accent2: #c00510;
  --text: #111111;
  --muted: #8a8a8a;
  --dark: #111111;
  --yellow: #ffd400;
  font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
  background: var(--bg);
}

body.constructor-v2 .site-header {
  display: none;
}

body.constructor-v2 .header {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  justify-content: initial;
  height: 58px;
  padding: 10px 18px;
  gap: 14px;
  background: #111111;
  color: #ffffff;
  border-bottom: 0;
  overflow: hidden;
}

body.constructor-v2 .designer-product-title {
  color: #ffffff;
  font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
  font-size: 15px;
  font-weight: 900;
  letter-spacing: 0;
}

body.constructor-v2 .designer-product-meta {
  color: rgba(255, 255, 255, 0.62);
}

body.constructor-v2 .designer-product {
  min-width: 0;
  overflow: hidden;
}

body.constructor-v2 .designer-product-title,
body.constructor-v2 .designer-product-meta {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

body.constructor-v2 .constructor-logo {
  display: inline-grid;
  place-items: center;
  width: 126px;
  height: 44px;
  margin-right: 0;
  border-radius: 10px;
  background: #e30613;
  color: #ffffff;
  font-size: 24px;
  font-weight: 900;
  letter-spacing: -0.03em;
  line-height: 1;
  text-decoration: none;
  transition: transform 0.15s ease, background 0.15s ease;
}

body.constructor-v2 .constructor-logo:hover {
  background: #ff1020;
  transform: translateY(-1px);
}

body.constructor-v2 .undo-btn,
body.constructor-v2 .btn {
  border-radius: 4px;
  font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
  font-weight: 800;
}

body.constructor-v2 .undo-btn {
  background: #262626;
  border-color: #333333;
  color: #ffffff;
}

body.constructor-v2 .undo-btn:hover {
  border-color: #e30613;
  color: #ffd400;
}

body.constructor-v2 .add-btn,
body.constructor-v2 .btn-primary,
body.constructor-v2 .mobile-add-fab,
body.constructor-v2 .mobile-order-btn {
  background: #e30613;
  box-shadow: 0 6px 16px rgba(227, 6, 19, 0.32);
}

body.constructor-v2 .btn-primary:hover,
body.constructor-v2 .mobile-order-btn:active {
  background: #c00510;
}

body.constructor-v2 .btn-ghost {
  background: #ffffff;
  border: 1.5px solid #d0d0d0;
  color: #111111;
}

body.constructor-v2 .workspace {
  display: grid;
  grid-template-columns: 280px minmax(0, 1fr) 320px;
  min-height: 0;
  background: #f4f4f4;
}

body.constructor-v2 .panel-left {
  width: auto;
  padding: 0;
  gap: 0;
  border-right: 1px solid #e5e5e5;
  background: #ffffff;
}

body.constructor-v2 .v2-tool-tabs {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  border-bottom: 1px solid #e5e5e5;
}

body.constructor-v2 .v2-tool-tab {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 7px;
  min-height: 66px;
  min-width: 0;
  padding: 10px 6px;
  border: 0;
  border-right: 1px solid #e5e5e5;
  background: #fafafa;
  color: #4a4a4a;
  cursor: pointer;
  font-family: inherit;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.1;
  text-align: center;
  overflow: hidden;
}

body.constructor-v2 .v2-tool-tab:last-child {
  border-right: 0;
}

body.constructor-v2 .v2-tool-tab strong {
  display: block;
  width: 26px;
  height: 26px;
  margin-bottom: 0;
  color: #111111;
  font-size: 22px;
  line-height: 1;
  text-align: center;
}

body.constructor-v2 label.v2-tool-tab input {
  display: none;
}

body.constructor-v2 .v2-tool-tab.active {
  background: #ffffff;
  color: #e30613;
  box-shadow: inset 0 -2px #e30613;
}

body.constructor-v2 .v2-left-section {
  padding: 16px;
  border-bottom: 1px solid #e5e5e5;
}

body.constructor-v2 .selector-label,
body.constructor-v2 .panel-label,
body.constructor-v2 .add-menu-title {
  color: #4a4a4a;
  font-size: 11px;
  font-weight: 900;
}

body.constructor-v2 .shirt-thumb {
  width: 104px;
  margin: 16px auto 4px;
  border-radius: 8px;
  border: 2px solid #e5e5e5;
}

body.constructor-v2 .shirt-thumb.active {
  border-color: #e30613;
  box-shadow: 0 0 0 3px rgba(227, 6, 19, 0.12);
}

body.constructor-v2 .side-select,
body.constructor-v2 input[type=text],
body.constructor-v2 select,
body.constructor-v2 .order-field input,
body.constructor-v2 .order-field textarea {
  border-radius: 4px;
  border: 1.5px solid #d0d0d0;
  background: #ffffff;
  color: #111111;
  font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
}

body.constructor-v2 .canvas-area {
  background:
    radial-gradient(circle at 50% 34%, rgba(255, 212, 0, 0.16), transparent 32%),
    #f4f4f4;
  padding: 22px;
}

body.constructor-v2 .canvas-wrap {
  padding: 18px;
  border-radius: 8px;
  background: #ffffff;
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
}

body.constructor-v2 #mainCanvas {
  filter: drop-shadow(0 12px 24px rgba(0, 0, 0, 0.12));
}

body.constructor-v2 .zone-hint {
  border-color: rgba(227, 6, 19, 0.42);
  background: rgba(227, 6, 19, 0.04);
}

body.constructor-v2 .zone-hint-label {
  color: rgba(227, 6, 19, 0.68);
  font-weight: 800;
}

body.constructor-v2 .panel-right {
  width: auto;
  border-left: 1px solid #e5e5e5;
}

body.constructor-v2 .panel-section {
  padding: 16px 20px;
}

body.constructor-v2 .field-label {
  color: #4a4a4a;
  font-weight: 700;
}

body.constructor-v2 .field-val {
  color: #e30613;
  font-weight: 900;
}

body.constructor-v2 input[type=range] {
  accent-color: #e30613;
}

body.constructor-v2 .layers-list {
  padding: 12px 20px;
}

body.constructor-v2 .layer-item {
  border-radius: 6px;
}

body.constructor-v2 .layer-item.selected {
  border-color: #e30613;
  background: #fff5f5;
}

body.constructor-v2 .export-section {
  background: #fafafa;
}

body.constructor-v2 .add-menu {
  top: 70px;
  border-radius: 8px;
}

body.constructor-v2 .add-menu-btn {
  border-radius: 6px;
  font-family: inherit;
  font-weight: 800;
}

body.constructor-v2 .add-menu-btn:hover {
  border-color: #e30613;
  color: #e30613;
}

body.constructor-v2 .order-card {
  border-radius: 8px;
}

body.constructor-v2 .order-title {
  font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
  font-weight: 900;
}

@media {{ $miniApp ? 'all' : '(max-width: 980px)' }} {
  body.constructor-v2 .header {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  body.constructor-v2 .header-right {
    display: none;
  }

  body.constructor-v2 .constructor-logo {
    width: 116px;
    height: 42px;
    font-size: 22px;
  }

  body.constructor-v2 .workspace {
    grid-template-columns: 220px minmax(0, 1fr);
  }

  body.constructor-v2 .panel-right {
    display: none;
  }
}

@media {{ $miniApp ? 'all' : '(max-width: 980px)' }} {
  body.constructor-v2 .header {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    height: 54px;
    padding: 8px 12px;
    gap: 10px;
  }

  body.constructor-v2 .constructor-logo {
    width: 42px;
    height: 38px;
    margin-right: 8px;
    overflow: hidden;
    font-size: 0;
    transform: rotate(-4deg);
  }

  body.constructor-v2 .constructor-logo::first-letter {
    font-size: 24px;
  }

  body.constructor-v2 .header-center {
    justify-content: flex-end;
  }

  body.constructor-v2 .workspace {
    display: flex;
  }

  body.constructor-v2 .canvas-area {
    padding: 12px;
  }

  body.constructor-v2 .canvas-wrap {
    padding: 8px;
  }

  body.constructor-v2 .mobile-bottom-bar {
    height: calc(64px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
    padding-bottom: max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px));
    box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.08);
  }

  body.constructor-v2 .mobile-add-fab {
    width: 50px;
    height: 50px;
    margin-top: -18px;
    border: 4px solid #ffffff;
  }

  body.constructor-v2 .panel-right,
  body.constructor-v2 .mobile-panel,
  body.constructor-v2 .mobile-ai-print-panel {
    bottom: calc(64px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
    max-height: calc(58vh - max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
  }

  body.constructor-v2 .add-menu {
    bottom: calc(76px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
  }

  body.constructor-v2 .order-dialog {
    padding: 14px 12px calc(14px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
  }

  body.constructor-v2 .order-card {
    max-height: calc(100dvh - 28px - max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px)));
    overflow-y: auto;
  }

  body.constructor-v2 .panel-right.mobile-open {
    display: flex;
  }
}
@include('constructor.partials.editor-tools-style')
@if ($miniApp)
body.constructor-mini-app {
  max-width: 560px;
  width: 100%;
  margin-inline: auto;
  height: 100dvh;
}
body.constructor-mini-app .panel-left { display: none; }
body.constructor-mini-app .header-right, body.constructor-mini-app .add-btn { display: none; }
body.constructor-mini-app .panel-right, body.constructor-mini-app .mobile-panel {
  left: 50%; right: auto; transform: translateX(-50%);
  width: min(100%, 560px);
  border-left: 0;
}
body.constructor-mini-app .panel-right.mobile-open, body.constructor-mini-app .mobile-panel.mobile-open { animation: none; }
body.constructor-mini-app .constructor-logo {
  font-size: 24px; transform: none; width: 42px; margin: 0;
}
body.constructor-mini-app .order-dialog { left: 50%; right: auto; transform: translateX(-50%); width: min(100%, 560px); }
body.constructor-mini-app .add-menu { max-width: calc(min(100vw, 560px) - 24px); }
@endif
@include('constructor.partials.studio-layout')
</style>
@include('partials.telegram-mini-app')
</head>
<body class="constructor-v2{{ $miniApp ? ' constructor-mini-app' : '' }}">
@include('partials.gtm-body')

<!-- SITE HEADER -->
@if (!$miniApp)
<header class="site-header">
  <div class="site-header-inner">
    <a class="site-logo" href="{{ route('home') }}">PrintLab</a>
    <nav class="site-nav" aria-label="{{ __('site.constructor_main_menu') }}">
      <a href="{{ route('catalog.index') }}">{{ __('site.nav_catalog') }}</a>
      <a href="{{ route('catalog.index') }}#prints">{{ __('site.nav_prints') }}</a>
      <a href="{{ route('catalog.index') }}#products">{{ __('site.nav_create') }}</a>
      <a href="{{ route('home') }}#contacts">{{ __('site.nav_contacts') }}</a>
      @auth
        <a href="{{ route('account.index') }}">{{ __('auth.my_account') }}</a>
      @else
        <a href="{{ route('login') }}">{{ __('site.topbar_login') }}</a>
      @endauth
    </nav>
  </div>
</header>
@endif

<!-- CONSTRUCTOR TOOLBAR -->
<div class="header">
  <a class="constructor-logo" href="{{ $miniAppBack }}" aria-label="{{ __('site.constructor_home') }}">{{ $miniApp ? '←' : 'PrintLab' }}</a>
  <div class="designer-product">
    <div class="designer-product-title">{{ $productName }}</div>
    <div class="designer-product-meta">
      {{ number_format($product->base_price + $variant->price_modifier, 0, '.', ' ') }} UZS
    </div>
  </div>
  <div class="header-center">
    <button type="button" id="editorUndo" class="undo-btn" disabled aria-label="{{ __('site.constructor_undo') }}" onclick="undo()" title="{{ __('site.constructor_undo') }}"><svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5 3 11l6 6M3 11h11q7 0 7 8"/></svg></button>
    <button class="add-btn" onclick="toggleAddMenu()" title="{{ __('site.constructor_add') }}">+</button>
    <button type="button" id="editorRedo" class="undo-btn" disabled aria-label="{{ __('site.constructor_redo') }}" onclick="redo()" title="{{ __('site.constructor_redo') }}"><svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5 6 6-6 6m6-6H10q-7 0-7 8"/></svg></button>
    <button type="button" id="editorSaveDraft" class="undo-btn" aria-label="{{ __('site.drafts_save') }}" onclick="saveDraftToServer()" title="{{ __('site.drafts_save') }}"><svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12q1 0 1 1v17l-7-4-7 4V4q0-1 1-1Z"/></svg></button>
  </div>
  <div class="header-right">
    <button class="btn btn-primary" onclick="openOrderDialog()">{{ __('site.editor_review') }}</button>
  </div>
</div>

<!-- ADD MENU -->
<div class="add-menu" id="addMenu">
  <div class="add-menu-title">{{ __('site.constructor_add_element') }}</div>
  <div class="add-menu-grid">
    <label class="add-menu-btn">
      <span class="ami">🖼</span>{{ __('site.constructor_photo') }}
      <input type="file" accept="image/*" style="display:none" onchange="addImage(event)">
    </label>
    <button class="add-menu-btn" onclick="addText();closeAddMenu()">
      <span class="ami">T</span>{{ __('site.constructor_text') }}
    </button>
    <button class="add-menu-btn" onclick="addShape('rect');closeAddMenu()">
      <span class="ami">▭</span>{{ __('site.constructor_shape') }}
    </button>
    <button class="add-menu-btn" onclick="addShape('circle');closeAddMenu()">
      <span class="ami">○</span>{{ __('site.constructor_circle') }}
    </button>
    <button class="add-menu-btn" onclick="addShape('star');closeAddMenu()">
      <span class="ami">★</span>{{ __('site.constructor_star') }}
    </button>
    <label class="add-menu-btn">
      <span class="ami">👕</span>{{ __('site.editor_mockup') }}
      <input type="file" accept="image/*" style="display:none" onchange="loadShirtPhoto(event)">
    </label>
  </div>
</div>

<!-- WORKSPACE -->
<div class="workspace">

  <!-- LEFT: product selector -->
  <div class="panel-left">
    <div class="v2-tool-tabs" aria-label="{{ __('site.constructor_settings') }}">
      <button class="v2-tool-tab active" type="button" onclick="toggleAddMenu()"><strong>✦</strong>{{ __('site.constructor_tool_prints') }}</button>
      <label class="v2-tool-tab">
        <strong>↥</strong>{{ __('site.constructor_photo') }}
        <input type="file" accept="image/*" style="display:none" onchange="addImage(event)">
      </label>
      <button class="v2-tool-tab" type="button" onclick="addText()"><strong>T</strong>{{ __('site.constructor_text') }}</button>
      <button class="v2-tool-tab" type="button" onclick="addShape('rect')"><strong>□</strong>{{ __('site.constructor_shape') }}</button>
    </div>
    <div class="v2-left-section" id="desktopAiPrintMount">
      <div class="ai-print-panel" id="aiPrintPanel" data-ai-generate-route="/api/generated-prints">
        <div class="ai-print-head">
          <div class="ai-print-title">{{ __('site.constructor_ai_print') }}</div>
          <div class="ai-prompt-counter" id="aiPromptCounter">0/250</div>
        </div>
        <textarea
          class="ai-prompt-input"
          id="aiPromptInput"
          maxlength="250"
          placeholder="{{ __('site.constructor_ai_placeholder') }}"
          oninput="updateAiPromptCounter()"
        ></textarea>
        <label class="ai-reference-label" for="aiReferenceInput">
          {{ __('site.constructor_ai_reference') }}
          <input id="aiReferenceInput" type="file" accept="image/png,image/jpeg,image/webp" style="display:none" onchange="updateAiReferencePreview()">
        </label>
        <div class="ai-reference-name" id="aiReferenceName"></div>
        <div class="ai-reference-preview" id="aiReferencePreview">
          <img id="aiReferencePreviewImg" alt="Preview">
          <span id="aiReferencePreviewText">{{ __('site.constructor_ai_reference_loaded') }}</span>
        </div>
        <button class="btn btn-primary ai-generate-btn" id="aiGenerateBtn" type="button" onclick="handleAiGenerate()" disabled>{{ __('site.constructor_ai_generate') }}</button>
        <a class="btn btn-ghost ai-studio-link" href="{{ route($miniApp ? 'mini-app.ai-studio' : 'ai-studio.show', ['product' => $product, 'variant' => $variant->id, 'side' => $side], !$miniApp) }}">{{ __('site.ai_studio_short_link') }}</a>
        <div class="external-ai-panel">
          <div class="external-ai-title">{{ __('site.constructor_external_ai_title') }}</div>
          <div class="ai-print-message" id="externalAiMessage">{{ __('site.constructor_external_ai_hint') }}</div>
          <div class="external-ai-actions">
            <button class="btn btn-ghost" type="button" onclick="copyExternalAiPrompt()">{{ __('site.constructor_external_ai_copy_prompt') }}</button>
            <button class="btn btn-ghost" type="button" onclick="openExternalAiChat()">{{ __('site.constructor_external_ai_open_chatgpt') }}</button>
            <label class="btn btn-primary external-ai-upload">
              {{ __('site.constructor_external_ai_upload_result') }}
              <input type="file" accept="image/*" style="display:none" onchange="addImage(event)">
            </label>
          </div>
          <textarea class="external-ai-prompt" id="externalAiPromptBox" readonly></textarea>
        </div>
        <div class="ai-print-message" id="aiPrintMessage"></div>
      </div>
    </div>
    <div class="shirt-thumb active" id="thumb0" onclick="selectShirtView(0)">
      <canvas id="thumbCanvas0" width="80" height="80"></canvas>
    </div>
    <div class="selector-section">
      <div class="selector-label">{{ __('site.constructor_variant') }}</div>
      <select class="side-select" id="variantSelect" aria-label="{{ __('site.constructor_variant') }}" onchange="changeConstructorVariant(this.value)">
        @foreach ($product->variants as $item)
          <option value="{{ $item->id }}" @selected($item->id === $variant->id)>
            {{ $colorLabel($item->color) }}@if($item->size) / {{ $item->size }}@endif
          </option>
        @endforeach
      </select>
    </div>
    <div class="selector-section">
      <div class="selector-label">{{ __('site.constructor_side') }}</div>
      <select class="side-select" id="sideSelect" aria-label="{{ __('site.constructor_side') }}" onchange="changeConstructorSide(this.value)">
        @if ($product->type === \App\Enums\ProductType::Mug)
          <option value="front" @selected($side === 'front')>{{ __('site.constructor_side_left') }}</option>
          <option value="back" @selected($side === 'back')>{{ __('site.constructor_side_right') }}</option>
        @else
          <option value="front" @selected($side === 'front')>{{ __('site.constructor_side_front') }}</option>
          <option value="back" @selected($side === 'back')>{{ __('site.constructor_side_back') }}</option>
        @endif
      </select>
    </div>
  </div>

  <!-- CANVAS -->
  <div class="stage">
    <button class="product-switch" id="mTabVariants" onclick="mobileSwitchTab('variants')">
      <span>{{ $colorLabel($variant->color) }}@if($variant->size) / {{ $variant->size }}@endif</span>
      <span id="sideName"></span><span aria-hidden="true">⌄</span>
    </button>
    <div class="canvas-area" id="canvasArea">
      <div class="canvas-wrap" id="canvasWrap">
        <canvas id="mainCanvas"></canvas>
        <div class="zone-hint" id="zoneHint">
          <span class="zone-hint-label" id="zoneLabel">{{ __('site.constructor_print_zone') }}</span>
        </div>
      </div>
    </div>
    <div id="fitNotice" role="status" hidden>
      <span>{{ __('site.editor_overflow') }}</span>
      <button type="button" onclick="fitPrint()">{{ __('site.editor_fit') }}</button>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="panel-right">

    <button class="finish-panel" onclick="mobileSwitchTab(null)">{{ __('site.editor_done') }}</button>
    <!-- TEXT OPTIONS -->
    <div class="panel-section" id="textPanel" hidden>
      <div class="panel-label">{{ __('site.constructor_text_panel') }}</div>
      <div class="field-group">
        <input type="text" id="textInput" aria-label="{{ __('site.constructor_text') }}" placeholder="{{ __('site.constructor_text') }}..." value="" oninput="updateSelectedText()">
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_font') }}</div>
        <select id="fontSel" aria-label="{{ __('site.constructor_font') }}" onchange="updateSelectedText()">
          <option value="Syne">Syne</option>
          <option value="Impact">Impact</option>
          <option value="Georgia">Georgia</option>
          <option value="DM Sans">DM Sans</option>
          <option value="Courier New">Courier New</option>
          <option value="Arial Black">Arial Black</option>
        </select>
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_size') }} <span class="field-val" id="fsVal">48</span>px</div>
        <input type="range" id="fontSizeR" aria-label="{{ __('site.constructor_size') }}" min="12" max="200" value="48" oninput="document.getElementById('fsVal').textContent=this.value;updateSelectedText()">
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_color') }}</div>
        <div class="color-row">
          <input type="color" id="textColorPick" aria-label="{{ __('site.constructor_color') }}" value="#000000" oninput="updateSelectedText()">
          <input type="text" id="textColorHex" aria-label="{{ __('site.constructor_color') }}" value="#000000" placeholder="#000000" style="flex:1" oninput="syncTxtColor()">
        </div>
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_bold') }}</div>
        <button class="btn btn-ghost" id="boldBtn" aria-label="{{ __('site.constructor_bold') }}" onclick="toggleBold()" style="width:100%">B</button>
      </div>
    </div>

    <!-- TRANSFORM -->
    <div class="panel-section" id="transformPanel" style="display:none">
      <div class="panel-label">{{ __('site.constructor_transform') }}</div>
      <div class="editor-quick-tools">
        <button type="button" class="btn btn-ghost" onclick="duplicateSelectedLayer()">{{ __('site.constructor_duplicate') }}</button>
        <button type="button" class="btn btn-ghost" onclick="centerSelectedLayer()">{{ __('site.constructor_center') }}</button>
        <button type="button" class="btn btn-ghost" onclick="moveSelectedLayer(1)">{{ __('site.constructor_layer_up') }}</button>
        <button type="button" class="btn btn-ghost" onclick="moveSelectedLayer(-1)">{{ __('site.constructor_layer_down') }}</button>
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_rotation') }} <span class="field-val" id="rotVal">0</span>°</div>
        <input type="range" id="rotR" aria-label="{{ __('site.constructor_rotation') }}" min="-180" max="180" value="0" oninput="document.getElementById('rotVal').textContent=this.value;updateTransform('rotation',parseFloat(this.value))">
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_scale') }} <span class="field-val" id="scaleVal">100</span>%</div>
        <input type="range" id="scaleR" aria-label="{{ __('site.constructor_scale') }}" min="5" max="400" value="100" oninput="document.getElementById('scaleVal').textContent=this.value;updateTransform('scale',parseFloat(this.value)/100)">
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_opacity') }} <span class="field-val" id="opVal">100</span>%</div>
        <input type="range" id="opR" aria-label="{{ __('site.constructor_opacity') }}" min="0" max="100" value="100" oninput="document.getElementById('opVal').textContent=this.value;updateTransform('opacity',parseFloat(this.value)/100)">
      </div>
      <div class="field-group">
        <div class="field-label">{{ __('site.constructor_blend') }}</div>
        <select id="blendSel" aria-label="{{ __('site.constructor_blend') }}" onchange="updateTransform('blend',this.value)">
          <option value="source-over">{{ __('site.constructor_normal_blend') }}</option>
          <option value="multiply">Multiply</option>
          <option value="screen">Screen</option>
          <option value="overlay">Overlay</option>
          <option value="darken">Darken</option>
          <option value="lighten">Lighten</option>
          <option value="color-dodge">Color Dodge</option>
          <option value="color-burn">Color Burn</option>
        </select>
      </div>
    </div>

    <!-- LAYERS -->
    <div class="panel-section" id="layersHeading" style="padding-bottom:0;border-bottom:none">
      <div class="panel-label">{{ __('site.constructor_layers') }} <span style="color:var(--accent);font-weight:600" id="layerCnt">0</span></div>
    </div>
    <div class="layers-list" id="layersList">
      <div class="layers-empty" id="layersEmpty">{{ __('site.constructor_empty_layers') }}</div>
    </div>

    <details class="export-section">
      <summary>{{ __('site.editor_export') }}</summary>
      <button class="btn btn-ghost" onclick="exportPrintOnly()">{{ __('site.constructor_export_print') }}</button>
      <button class="btn btn-ghost" onclick="exportLayers()">{{ __('site.constructor_export_layers') }}</button>
      <button class="btn btn-ghost" onclick="exportFull()">{{ __('site.constructor_export_full') }}</button>
    </details>
  </div>
</div>

<!-- ═══ MOBILE BOTTOM BAR (≤768px) ═══ -->
<div class="mobile-bottom-bar" id="mobileBottomBar">
  <label class="mobile-tab-btn first-action">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 3h16q1 0 1 1v16q0 1-1 1H4q-1 0-1-1V4q0-1 1-1ZM3 17l5-5 3 3 5-6 5 5M9 8a1 1 0 1 1-2 0 1 1 0 1 1 2 0"/></svg>{{ __('site.constructor_photo') }}
    <input id="startPhoto" type="file" accept="image/*" onchange="addImage(event)">
  </label>
  <button class="mobile-tab-btn first-action" onclick="addText()"><svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7V4h16v3m-8-3v16m-4 0h8"/></svg>{{ __('site.constructor_text') }}</button>
  <button class="mobile-tab-btn edit-action" id="mTabProps" onclick="mobileSwitchTab('props')">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h5m4 0h7M4 17h10m4 0h2M9 5h4v4H9zM14 15h4v4h-4z"/></svg>{{ __('site.editor_edit') }}
  </button>
  <button class="mobile-tab-btn edit-action" id="mTabLayers" onclick="mobileSwitchTab('layers')">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8l10-5 10 5-10 5zM2 12l10 5 10-5M2 16l10 5 10-5"/></svg>{{ __('site.constructor_layers') }}
  </button>
  <button class="mobile-tab-btn mobile-ai-print-featured" id="mTabAi" onclick="mobileSwitchTab('ai')">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4Q9 12 2 13q7 1 8 9 1-8 8-9-7-1-8-9ZM19 2v6m-3-3h6"/></svg>{{ __('site.constructor_ai_print') }}
  </button>
  <button class="mobile-tab-btn mobile-add-fab" onclick="toggleAddMenu()">
    <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16M4 12h16"/></svg>{{ __('site.editor_more') }}
  </button>
  <button class="mobile-order-btn" onclick="openOrderDialog()">{{ __('site.editor_review') }}</button>
</div>

<!-- ═══ MOBILE AI PRINT PANEL ═══ -->
<div class="mobile-panel mobile-ai-print-panel" id="mobileAiPrintPanel">
  <div class="panel-handle"></div>
  <div id="mobileAiPrintMount"></div>
</div>

<!-- ═══ MOBILE VARIANTS PANEL ═══ -->
<div class="mobile-panel" id="mobileVariantsPanel">
  <div class="panel-handle"></div>
  <span class="selector-label">{{ __('site.constructor_variant') }}</span>
  <select class="side-select" aria-label="{{ __('site.constructor_variant') }}" onchange="changeConstructorVariant(this.value)">
    @foreach ($product->variants as $item)
      <option value="{{ $item->id }}" @selected($item->id === $variant->id)>
        {{ $colorLabel($item->color) }}@if($item->size) / {{ $item->size }}@endif
      </option>
    @endforeach
  </select>
  <span class="selector-label">{{ __('site.constructor_side') }}</span>
  <select class="side-select" aria-label="{{ __('site.constructor_side') }}" onchange="changeConstructorSide(this.value)">
    @if ($product->type === \App\Enums\ProductType::Mug)
      <option value="front" @selected($side === 'front')>{{ __('site.constructor_side_left') }}</option>
      <option value="back" @selected($side === 'back')>{{ __('site.constructor_side_right') }}</option>
    @else
      <option value="front" @selected($side === 'front')>{{ __('site.constructor_side_front') }}</option>
      <option value="back" @selected($side === 'back')>{{ __('site.constructor_side_back') }}</option>
    @endif
  </select>
</div>

<div class="toast" role="status" id="toast"></div>

<dialog class="order-dialog" id="orderDialog" aria-labelledby="reviewTitle">
  <section id="reviewCard" class="order-card">
    <h2 class="order-title" id="reviewTitle">{{ __('site.editor_review') }}</h2>
    <div id="reviewImages"></div>
    <strong>{{ $productName }}</strong>
    <div id="reviewMeta">
      <span>{{ $colorLabel($variant->color) }}@if($variant->size) / {{ $variant->size }}@endif</span>
      <strong>{{ number_format($product->base_price + $variant->price_modifier, 0, '.', ' ') }} UZS</strong>
    </div>
    <div class="order-actions">
      <button class="btn btn-ghost" onclick="closeOrderDialog()">{{ __('site.editor_edit') }}</button>
      <button class="btn btn-primary" onclick="showDelivery()">{{ __('site.editor_continue') }}</button>
    </div>
  </section>
  <form class="order-card" id="orderForm" hidden>
    <div class="order-title" id="deliveryTitle">{{ __('site.order_title') }}</div>
    <div class="order-field">
      <label for="customerName">{{ __('site.order_name') }}</label>
      <input id="customerName" name="customer_name" type="text" maxlength="255" required>
    </div>
    <div class="order-field">
      <label for="customerPhone">{{ __('site.order_phone') }}</label>
      <input id="customerPhone" name="customer_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="17" placeholder="+998 __ ___ __ __" required>
    </div>
    <div class="order-field">
      <label for="customerAddress">{{ __('site.order_delivery_address') }}</label>
      <textarea id="customerAddress" name="customer_address" maxlength="2000" required placeholder="{{ __('site.order_delivery_address_placeholder') }}"></textarea>
      <input id="customerCity" name="customer_city" type="hidden" value="Tashkent">
      <input id="deliveryLat" name="delivery_lat" type="hidden" required>
      <input id="deliveryLng" name="delivery_lng" type="hidden" required>
      <div class="order-delivery-map" id="deliveryMap" aria-label="{{ __('site.order_delivery_map') }}"></div>
      <div class="order-delivery-tools">
        <button class="btn btn-ghost" type="button" onclick="requestDeliveryLocation()">{{ __('site.order_use_gps') }}</button>
      </div>
      <div class="order-delivery-hint" id="deliveryMapHint">{{ __('site.order_delivery_map_hint') }}</div>
    </div>
    <div class="order-field">
      <label for="customerComment">{{ __('site.order_comment') }}</label>
      <textarea id="customerComment" name="customer_comment" maxlength="2000"></textarea>
    </div>
    <div class="order-error" id="orderError"></div>
    <div class="order-actions">
      <button class="btn btn-ghost" type="button" onclick="closeOrderDialog()">{{ __('site.order_cancel') }}</button>
      <button class="btn btn-primary" type="submit">{{ __('site.order_submit') }}</button>
    </div>
  </form>
</dialog>

<script>
// ============================================================
// CANVAS SETUP
// ============================================================
const canvas = document.getElementById('mainCanvas');
const ctx = canvas.getContext('2d');
const constructorConfig = window.constructorConfig || {};
const AI_STUDIO_STORAGE_KEY = 'printlab.pendingAiPrint';

// Scale canvas to fit area
@include('constructor.partials.canvas-coordinates')
function resizeCanvas() {
  const area = document.getElementById('canvasArea');
  const padding = @json($miniApp) || window.innerWidth <= 980 ? 40 : 80;
  const size = Math.max(1, Math.min(area.clientWidth - padding, area.clientHeight - padding, LOGICAL_CANVAS_SIZE));
  if (legacyDraftCanvasSize === null) legacyDraftCanvasSize = size;
  if (canvas.width !== LOGICAL_CANVAS_SIZE) canvas.width = LOGICAL_CANVAS_SIZE;
  if (canvas.height !== LOGICAL_CANVAS_SIZE) canvas.height = LOGICAL_CANVAS_SIZE;
  canvas.style.width = size + 'px';
  canvas.style.height = size + 'px';
  positionZoneHint();
  renderAll();

  if (inlineTextEditor) {
    const layer = layers.find(l => l.id === Number(inlineTextEditor.dataset.layerId));
    if (layer) syncInlineEditorToLayer(layer, inlineTextEditor);
  }
}

new ResizeObserver(resizeCanvas).observe(document.getElementById('canvasArea'));
window.addEventListener('resize', () => {
  if (!@json($miniApp) && window.innerWidth > 980) mobileSwitchTab(null);
  resizeCanvas();
});

// ============================================================
// STATE
// ============================================================
let shirtImg = null;     // loaded from file or backend product mockup
let productMockupError = false;
let shirtBase = null;    // colored base image
let layers = [];
let selectedId = null;
let nextId = 1;
let history = [];
let future = [];
let inlineTextEditor = null;
let inlineTextOriginal = '';

function constructorDraftKey(side = constructorConfig.printArea?.side || 'front') {
  return [
    'printlab.constructorDraft',
    constructorConfig.product?.id || 'product',
    side
  ].join(':');
}

// ─────────────────────────────────────────────────────────────
// Draft storage: IndexedDB (large quota) with sessionStorage fallback.
//
// sessionStorage caps out at ~5MB per origin. A single uploaded photo
// becomes a ~2–3MB base64 data URL inside the layer, so saving drafts
// for both sides easily exceeds the quota — the second save then fails
// silently and the layer "disappears" when the user comes back to that
// side. IndexedDB has a much higher quota (typically hundreds of MB).
// ─────────────────────────────────────────────────────────────
const DRAFT_DB_NAME = 'printlab_constructor';
const DRAFT_STORE = 'drafts';
const DRAFT_DB_VERSION = 1;

let draftDbPromise = null;
function openDraftDb() {
  if (draftDbPromise) return draftDbPromise;
  if (typeof indexedDB === 'undefined') {
    return Promise.reject(new Error('indexedDB_unavailable'));
  }
  draftDbPromise = new Promise((resolve, reject) => {
    let req;
    try { req = indexedDB.open(DRAFT_DB_NAME, DRAFT_DB_VERSION); }
    catch (err) { reject(err); return; }
    req.onupgradeneeded = () => {
      const db = req.result;
      if (!db.objectStoreNames.contains(DRAFT_STORE)) db.createObjectStore(DRAFT_STORE);
    };
    req.onsuccess = () => resolve(req.result);
    req.onerror = () => reject(req.error);
    req.onblocked = () => reject(new Error('indexedDB_blocked'));
  }).catch(err => { draftDbPromise = null; throw err; });
  return draftDbPromise;
}

async function draftPut(key, value) {
  const db = await openDraftDb();
  await new Promise((resolve, reject) => {
    const tx = db.transaction(DRAFT_STORE, 'readwrite');
    tx.objectStore(DRAFT_STORE).put(value, key);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
    tx.onabort = () => reject(tx.error);
  });
}

async function draftGet(key) {
  const db = await openDraftDb();
  return await new Promise((resolve, reject) => {
    const tx = db.transaction(DRAFT_STORE, 'readonly');
    const r = tx.objectStore(DRAFT_STORE).get(key);
    r.onsuccess = () => resolve(r.result ?? null);
    r.onerror = () => reject(r.error);
  });
}

async function draftDelete(key) {
  const db = await openDraftDb();
  await new Promise((resolve, reject) => {
    const tx = db.transaction(DRAFT_STORE, 'readwrite');
    tx.objectStore(DRAFT_STORE).delete(key);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

let draftQuotaWarned = false;
let pendingSavePromise = Promise.resolve();
function saveCurrentSideDraft() {
  // Snapshot synchronously so the saved data reflects the moment of the call,
  // even if a navigation is queued immediately after.
  const key = constructorDraftKey();
  const payload = {
    canvasSize: LOGICAL_CANVAS_SIZE,
    layers: serializeLayers(),
    selectedId: selectedId ? String(selectedId) : null,
  };

  pendingSavePromise = pendingSavePromise.then(async () => {
    try {
      await draftPut(key, payload);
      draftQuotaWarned = false;
      // One-time cleanup: remove any legacy sessionStorage entry for this key
      // so we don't keep stale data around after migration.
      try { sessionStorage.removeItem(key); } catch (_) {}
    } catch (error) {
      // IndexedDB unavailable or write failed — try sessionStorage as last resort.
      try {
        sessionStorage.setItem(key, JSON.stringify(payload));
        draftQuotaWarned = false;
      } catch (sessionError) {
        if (!draftQuotaWarned) {
          draftQuotaWarned = true;
          try { showToast(@json(__('site.constructor_draft_quota_warning'))); } catch (_) {}
          console.warn('Constructor draft save failed', error, sessionError);
        }
      }
    }
  });

  return pendingSavePromise;
}

let draftSaveTimer = null;
function scheduleCurrentSideDraftSave() {
  if (draftSaveTimer) clearTimeout(draftSaveTimer);
  draftSaveTimer = setTimeout(() => {
    saveCurrentSideDraft().catch(error => {
      console.warn('Constructor draft autosave failed', error);
    });
  }, 300);
}

function layerFromDraft(raw) {
  const layer = {
    id: Number(raw.id),
    type: raw.type,
    name: raw.name,
    x: Number(raw.x),
    y: Number(raw.y),
    rotation: Number(raw.rotation || 0),
    scale: Number(raw.scale || 1),
    opacity: Number(raw.opacity ?? 1),
    blend: raw.blend || 'source-over',
  };

  if (raw.type === 'text') {
    return {
      ...layer,
      text: raw.text || '',
      fontFamily: raw.fontFamily || 'Syne',
      fontSize: Number(raw.fontSize || 48),
      color: raw.color || '#111111',
      bold: !!raw.bold,
    };
  }

  if (raw.type === 'image') {
    return {
      ...layer,
      src: raw.src || '',
      originalFileName: raw.originalFileName || raw.name || 'image.png',
      generatedPrintId: raw.generatedPrintId || null,
      generatedImageUrl: raw.generatedImageUrl || null,
      w: Number(raw.width || raw.w || 160),
      h: Number(raw.height || raw.h || 160),
    };
  }

  return {
    ...layer,
    w: Number(raw.width || raw.w || 120),
    h: Number(raw.height || raw.h || 80),
    r: Number(raw.radius || raw.r || 50),
    color: raw.color || '#007aff',
  };
}

async function restoreCurrentSideDraft() {
  const draft = await readConstructorDraft();
  if (!Array.isArray(draft?.layers) || draft.layers.length === 0) return;

  layers = draft.layers.map(layerFromDraft);
  selectedId = layers.find(layer => layer.id === Number(draft.selectedId))?.id ?? layers[layers.length - 1]?.id ?? null;
  nextId = layers.reduce((max, layer) => {
    const id = Number(layer.id);
    return Number.isFinite(id) ? Math.max(max, id + 1) : max;
  }, nextId);

  hydrateLayerImages(layers, () => renderAll());
  refreshUI();
}

async function readConstructorDraft(side = constructorConfig.printArea?.side || 'front') {
  const key = constructorDraftKey(side);
  let draft = null;

  try {
    draft = await draftGet(key);
  } catch (_) {
    // IndexedDB failed; fall through to sessionStorage fallback below.
  }

  if (!draft) {
    try {
      const legacy = sessionStorage.getItem(key);
      if (legacy) draft = JSON.parse(legacy);
    } catch (_) {}
  }

  return normalizeDraftCoordinates(draft);
}

function hydrateLayerImages(layerList, onLoad = null) {
  const pending = [];

  layerList.forEach(layer => {
    if (layer.type !== 'image' || !layer.src) return;
    if (layer.img) return;

    const img = new Image();
    layer.imgReady = new Promise((resolve) => {
      img.onload = () => { layer.img = img; if (onLoad) onLoad(); resolve(true); };
      img.onerror = () => { resolve(false); };
    });
    pending.push(layer.imgReady);
    img.src = layer.src;
  });

  return Promise.all(pending);
}

async function waitForLayerImages() {
  const pending = layers
    .filter(layer => layer.type === 'image' && layer.imgReady && !layer.img)
    .map(layer => layer.imgReady);
  if (pending.length === 0) return;
  await Promise.all(pending);
}

function clearConstructorDrafts() {
  ['front', 'back'].forEach(side => {
    const key = constructorDraftKey(side);
    try { sessionStorage.removeItem(key); } catch (_) {}
    draftDelete(key).catch(() => {});
  });
}

@include('constructor.partials.print-bounds')

function layerFont(layer) {
  return `${layer.bold ? 'bold ' : ''}${layer.fontSize}px ${layer.fontFamily}`;
}

// ============================================================
// LOAD PRODUCT MOCKUP FROM BACKEND
// ============================================================
function loadProductMockup() {
  const side = constructorConfig.printArea?.side || 'front';
  const url = side === 'back'
    ? (constructorConfig.variant?.mockup_back_url || constructorConfig.variant?.mockup_front_url)
    : constructorConfig.variant?.mockup_front_url;

  if (!url) {
    productMockupError = true;
    return;
  }

  const img = new Image();
  img.onload = () => {
    shirtImg = img;
    productMockupError = false;
    renderAll();
  };
  img.onerror = () => {
    productMockupError = true;
    shirtImg = null;
    renderAll();
    showToast(@json(__('site.constructor_product_image_load_error')));
  };
  img.src = url;
}

async function changeConstructorVariant(variantId) {
  // IndexedDB writes are async; we MUST wait for the draft to persist
  // before navigating, otherwise the in-flight write is cancelled by page unload
  // and the current side's design is lost.
  await saveCurrentSideDraft();
  const url = new URL(constructorConfig.routes.constructor, window.location.origin);
  url.searchParams.set('variant', variantId);
  url.searchParams.set('side', document.getElementById('sideSelect').value || 'front');
  window.location.href = url.toString();
}

async function changeConstructorSide(side) {
  await saveCurrentSideDraft();
  const url = new URL(constructorConfig.routes.constructor, window.location.origin);
  url.searchParams.set('variant', document.getElementById('variantSelect').value || constructorConfig.variant.id);
  url.searchParams.set('side', side);
  window.location.href = url.toString();
}

function drawProductMockup(mockupImage) {
  ctx.drawImage(mockupImage, 0, 0, canvas.width, canvas.height);
}

// ============================================================
// BUILT-IN SHIRT (realistic SVG-style on canvas)
// ============================================================
function drawBuiltInShirt(color) {
  const W = canvas.width, H = canvas.height;

  // Coordinates as fractions
  function p(fx, fy) { return [W * fx, H * fy]; }

  ctx.save();
  ctx.shadowColor = 'rgba(0,0,0,0.18)';
  ctx.shadowBlur = W * 0.06;
  ctx.shadowOffsetY = H * 0.03;

  ctx.beginPath();
  ctx.moveTo(...p(0.14, 0.16));          // left shoulder
  ctx.lineTo(...p(0.02, 0.30));          // left sleeve tip
  ctx.lineTo(...p(0.04, 0.33));
  ctx.lineTo(...p(0.18, 0.27));          // left armpit
  ctx.lineTo(...p(0.17, 0.88));          // left bottom
  ctx.quadraticCurveTo(...p(0.5, 0.96), ...p(0.83, 0.88));  // bottom curve
  ctx.lineTo(...p(0.82, 0.27));          // right armpit
  ctx.lineTo(...p(0.96, 0.33));
  ctx.lineTo(...p(0.98, 0.30));          // right sleeve tip
  ctx.lineTo(...p(0.86, 0.16));          // right shoulder
  // collar
  ctx.quadraticCurveTo(...p(0.76, 0.10), ...p(0.60, 0.10));
  ctx.quadraticCurveTo(...p(0.50, 0.08), ...p(0.40, 0.10));
  ctx.quadraticCurveTo(...p(0.24, 0.10), ...p(0.14, 0.16));
  ctx.closePath();

  ctx.fillStyle = color;
  ctx.fill();
  ctx.restore();

  // Fabric gradient highlight (left)
  const g1 = ctx.createLinearGradient(W*0.14, H*0.16, W*0.45, H*0.7);
  g1.addColorStop(0, 'rgba(255,255,255,0.12)');
  g1.addColorStop(0.5, 'rgba(255,255,255,0.04)');
  g1.addColorStop(1, 'rgba(0,0,0,0)');
  ctx.save();
  ctx.beginPath();
  ctx.moveTo(...p(0.14, 0.16));
  ctx.lineTo(...p(0.02, 0.30));
  ctx.lineTo(...p(0.04, 0.33));
  ctx.lineTo(...p(0.18, 0.27));
  ctx.lineTo(...p(0.17, 0.88));
  ctx.quadraticCurveTo(...p(0.5, 0.96), ...p(0.83, 0.88));
  ctx.lineTo(...p(0.82, 0.27));
  ctx.lineTo(...p(0.96, 0.33));
  ctx.lineTo(...p(0.98, 0.30));
  ctx.lineTo(...p(0.86, 0.16));
  ctx.quadraticCurveTo(...p(0.76, 0.10), ...p(0.60, 0.10));
  ctx.quadraticCurveTo(...p(0.50, 0.08), ...p(0.40, 0.10));
  ctx.quadraticCurveTo(...p(0.24, 0.10), ...p(0.14, 0.16));
  ctx.closePath();
  ctx.fillStyle = g1;
  ctx.fill();
  ctx.restore();

  // Right side shadow
  const g2 = ctx.createLinearGradient(W*0.6, H*0.2, W, H*0.9);
  g2.addColorStop(0, 'rgba(0,0,0,0)');
  g2.addColorStop(1, 'rgba(0,0,0,0.12)');
  ctx.save();
  ctx.beginPath();
  ctx.moveTo(...p(0.14, 0.16));
  ctx.lineTo(...p(0.02, 0.30));
  ctx.lineTo(...p(0.04, 0.33));
  ctx.lineTo(...p(0.18, 0.27));
  ctx.lineTo(...p(0.17, 0.88));
  ctx.quadraticCurveTo(...p(0.5, 0.96), ...p(0.83, 0.88));
  ctx.lineTo(...p(0.82, 0.27));
  ctx.lineTo(...p(0.96, 0.33));
  ctx.lineTo(...p(0.98, 0.30));
  ctx.lineTo(...p(0.86, 0.16));
  ctx.quadraticCurveTo(...p(0.76, 0.10), ...p(0.60, 0.10));
  ctx.quadraticCurveTo(...p(0.50, 0.08), ...p(0.40, 0.10));
  ctx.quadraticCurveTo(...p(0.24, 0.10), ...p(0.14, 0.16));
  ctx.closePath();
  ctx.fillStyle = g2;
  ctx.fill();
  ctx.restore();

  // Collar
  ctx.save();
  ctx.beginPath();
  ctx.moveTo(...p(0.33, 0.115));
  ctx.quadraticCurveTo(...p(0.5, 0.09), ...p(0.67, 0.115));
  ctx.quadraticCurveTo(...p(0.63, 0.195), ...p(0.5, 0.205));
  ctx.quadraticCurveTo(...p(0.37, 0.195), ...p(0.33, 0.115));
  ctx.closePath();
  ctx.fillStyle = shadeColor(color, -18);
  const cg = ctx.createLinearGradient(...p(0.33,0.11), ...p(0.5,0.20));
  cg.addColorStop(0, 'rgba(0,0,0,0.1)');
  cg.addColorStop(1, 'rgba(0,0,0,0.02)');
  ctx.fill();
  ctx.fillStyle = cg;
  ctx.fill();
  ctx.restore();

  // Outline
  ctx.save();
  ctx.beginPath();
  ctx.moveTo(...p(0.14, 0.16));
  ctx.lineTo(...p(0.02, 0.30));
  ctx.lineTo(...p(0.04, 0.33));
  ctx.lineTo(...p(0.18, 0.27));
  ctx.lineTo(...p(0.17, 0.88));
  ctx.quadraticCurveTo(...p(0.5, 0.96), ...p(0.83, 0.88));
  ctx.lineTo(...p(0.82, 0.27));
  ctx.lineTo(...p(0.96, 0.33));
  ctx.lineTo(...p(0.98, 0.30));
  ctx.lineTo(...p(0.86, 0.16));
  ctx.quadraticCurveTo(...p(0.76, 0.10), ...p(0.60, 0.10));
  ctx.quadraticCurveTo(...p(0.50, 0.08), ...p(0.40, 0.10));
  ctx.quadraticCurveTo(...p(0.24, 0.10), ...p(0.14, 0.16));
  ctx.closePath();
  ctx.strokeStyle = 'rgba(0,0,0,0.13)';
  ctx.lineWidth = 1.2;
  ctx.stroke();
  ctx.restore();

  // Bottom hem
  ctx.save();
  ctx.beginPath();
  ctx.moveTo(...p(0.17, 0.875));
  ctx.quadraticCurveTo(...p(0.5, 0.955), ...p(0.83, 0.875));
  ctx.lineTo(...p(0.83, 0.9));
  ctx.quadraticCurveTo(...p(0.5, 0.98), ...p(0.17, 0.9));
  ctx.closePath();
  ctx.fillStyle = shadeColor(color, -12);
  ctx.fill();
  ctx.restore();

  // Size tag
  ctx.save();
  ctx.fillStyle = shadeColor(color, -25);
  const tx = W*0.46, ty = H*0.095;
  ctx.fillRect(tx, ty, W*0.08, H*0.055);
  ctx.fillStyle = color === '#ffffff' ? '#888' : 'rgba(255,255,255,0.6)';
  ctx.font = `${W*0.022}px DM Sans, sans-serif`;
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillText('M', tx + W*0.04, ty + H*0.028);
  ctx.restore();
}

function shadeColor(hex, amt) {
  hex = hex.replace('#','');
  if (hex.length === 3) hex = hex.split('').map(c=>c+c).join('');
  let r = Math.max(0,Math.min(255,parseInt(hex.slice(0,2),16)+amt));
  let g = Math.max(0,Math.min(255,parseInt(hex.slice(2,4),16)+amt));
  let b = Math.max(0,Math.min(255,parseInt(hex.slice(4,6),16)+amt));
  return '#'+[r,g,b].map(v=>v.toString(16).padStart(2,'0')).join('');
}

// ============================================================
// LOAD SHIRT PHOTO FROM FILE
// ============================================================
function loadShirtPhoto(evt) {
  const file = evt.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = new Image();
    img.onload = () => {
      shirtImg = img;
      productMockupError = false;
      renderAll();
      showToast(@json(__('site.constructor_product_loaded')));
    };
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
  evt.target.value = '';
  closeAddMenu();
}

// ============================================================
// DRAW SHIRT LAYER
// ============================================================
function drawShirt() {
  if (shirtImg) {
    drawProductMockup(shirtImg);
  } else if (productMockupError) {
    ctx.save();
    ctx.fillStyle = '#1a1a2e';
    ctx.font = `${Math.max(13, canvas.width * 0.026)}px DM Sans, sans-serif`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    wrapCanvasText(@json(__('site.constructor_product_image_load_error')), canvas.width / 2, canvas.height / 2, canvas.width * 0.72, canvas.width * 0.04);
    ctx.restore();
  } else {
    ctx.save();
    ctx.fillStyle = '#8a8fa8';
    ctx.font = `${Math.max(13, canvas.width * 0.026)}px DM Sans, sans-serif`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(@json(__('site.constructor_product_loading')), canvas.width / 2, canvas.height / 2);
    ctx.restore();
  }
}

function wrapCanvasText(text, x, y, maxWidth, lineHeight) {
  const words = text.split(' ');
  const lines = [];
  let line = '';

  words.forEach(word => {
    const testLine = line ? `${line} ${word}` : word;
    if (ctx.measureText(testLine).width > maxWidth && line) {
      lines.push(line);
      line = word;
    } else {
      line = testLine;
    }
  });

  if (line) lines.push(line);

  const startY = y - ((lines.length - 1) * lineHeight) / 2;
  lines.forEach((item, index) => ctx.fillText(item, x, startY + index * lineHeight));
}

// ============================================================
// PRINT ZONE HINT
// ============================================================
function positionZoneHint() {
  const pz = getPZ();
  const wrap = document.getElementById('canvasWrap');
  const hint = document.getElementById('zoneHint');
  const rect = canvas.getBoundingClientRect();
  const wrapper = wrap.getBoundingClientRect();
  const scale = rect.width / canvas.width;
  hint.style.left = (rect.left - wrapper.left + pz.x * scale) + 'px';
  hint.style.top = (rect.top - wrapper.top + pz.y * scale) + 'px';
  hint.style.width = (pz.w * scale) + 'px';
  hint.style.height = (pz.h * scale) + 'px';
}

// ============================================================
// RENDER
// ============================================================
function renderAll() {
  const W = canvas.width, H = canvas.height;
  ctx.clearRect(0, 0, W, H);

  drawShirt();

  const overflow = outsidePrintZone(layers);
  if (document.body.classList.contains('has-art') !== (layers.length > 0)) {
    document.getElementById('toast').classList.remove('show');
  }
  document.getElementById('zoneLabel').hidden = layers.length > 0;
  document.getElementById('zoneHint').classList.toggle('outside', overflow);
  document.getElementById('fitNotice').hidden = !overflow;
  document.body.classList.toggle('has-art', layers.length > 0);
  document.getElementById('mTabProps').disabled = selectedId == null;
  if (!layers.length && ['layers','props'].includes(mobileActiveTab)) mobileSwitchTab(null);

  for (const layer of layers) {
    if (Number(inlineTextEditor?.dataset.layerId) === layer.id) continue;
    drawLayerToContext(ctx, layer, 0, 0);
    if (layer.id === selectedId) drawSelection(layer);
  }

  updateThumb();
}

function roundRect(c, x, y, w, h, r) {
  c.beginPath();
  c.moveTo(x+r, y);
  c.lineTo(x+w-r, y); c.arcTo(x+w, y, x+w, y+r, r);
  c.lineTo(x+w, y+h-r); c.arcTo(x+w, y+h, x+w-r, y+h, r);
  c.lineTo(x+r, y+h); c.arcTo(x, y+h, x, y+h-r, r);
  c.lineTo(x, y+r); c.arcTo(x, y, x+r, y, r);
  c.closePath();
}

function drawStar(c, cx, cy, r, pts) {
  c.beginPath();
  for (let i = 0; i < pts*2; i++) {
    const angle = (i * Math.PI / pts) - Math.PI/2;
    const rr = i%2===0 ? r : r*0.4;
    const x = cx + rr*Math.cos(angle);
    const y = cy + rr*Math.sin(angle);
    i===0 ? c.moveTo(x,y) : c.lineTo(x,y);
  }
  c.closePath();
}

const HANDLE_SIZE = 6;
const HANDLE_HIT_SIZE = 14;
const ROTATE_HANDLE_OFFSET = 30;
const DELETE_HANDLE_OFFSET = 16;
const MIN_LAYER_SCALE = 0.05;
const MAX_LAYER_SCALE = 4;

function getSelectionBounds(layer) {
  let bx, by, bw, bh;
  if (layer.type === 'text') {
    ctx.font = layerFont(layer);
    const tw = ctx.measureText(layer.text).width;
    bw = tw + 20; bh = layer.fontSize + 16;
    bx = -bw/2; by = -bh/2;
  } else if (layer.type === 'image') {
    bw = layer.w+8; bh = layer.h+8; bx = -bw/2; by = -bh/2;
  } else if (layer.type === 'rect') {
    bw = layer.w+8; bh = layer.h+8; bx = -bw/2; by = -bh/2;
  } else {
    const r = layer.r+8;
    bw = r*2; bh = r*2; bx = -r; by = -r;
  }

  return { bx, by, bw, bh };
}

function getSelectionHandlePoints(bounds) {
  const { bx, by, bw, bh } = bounds;
  return [
    { name: 'tl', x: bx, y: by },
    { name: 't', x: bx + bw / 2, y: by },
    { name: 'tr', x: bx + bw, y: by },
    { name: 'r', x: bx + bw, y: by + bh / 2 },
    { name: 'br', x: bx + bw, y: by + bh },
    { name: 'b', x: bx + bw / 2, y: by + bh },
    { name: 'bl', x: bx, y: by + bh },
    { name: 'l', x: bx, y: by + bh / 2 },
  ];
}

function getDeleteHandlePoint(bounds, scale = 1) {
  return {
    x: bounds.bx + bounds.bw + (DELETE_HANDLE_OFFSET / scale),
    y: bounds.by - (DELETE_HANDLE_OFFSET / scale),
  };
}

function drawSelection(layer) {
  if (inlineTextEditor && inlineTextEditor.dataset.layerId === String(layer.id)) return;

  ctx.save();
  ctx.translate(layer.x, layer.y);
  ctx.rotate(layer.rotation * Math.PI/180);
  ctx.scale(layer.scale, layer.scale);

  ctx.strokeStyle = '#007aff';
  ctx.lineWidth = 1.5 / layer.scale;
  ctx.setLineDash([4/layer.scale, 4/layer.scale]);

  const { bx, by, bw, bh } = getSelectionBounds(layer);
  ctx.strokeRect(bx, by, bw, bh);
  ctx.setLineDash([]);

  const rotateOffset = ROTATE_HANDLE_OFFSET / layer.scale;
  const rotateX = bx + bw / 2;
  const rotateY = by - rotateOffset;
  ctx.beginPath();
  ctx.moveTo(bx + bw / 2, by);
  ctx.lineTo(rotateX, rotateY);
  ctx.strokeStyle = '#007aff';
  ctx.lineWidth = 1.2 / layer.scale;
  ctx.stroke();

  const hs = HANDLE_SIZE/layer.scale;
  getSelectionHandlePoints({ bx, by, bw, bh }).forEach(({x: hx, y: hy}) => {
    ctx.beginPath();
    ctx.arc(hx, hy, hs, 0, Math.PI*2);
    ctx.fillStyle = '#007aff';
    ctx.fill();
    ctx.strokeStyle = 'white';
    ctx.lineWidth = 1.5/layer.scale;
    ctx.stroke();
  });

  ctx.beginPath();
  ctx.arc(rotateX, rotateY, hs, 0, Math.PI*2);
  ctx.fillStyle = '#ff3b5c';
  ctx.fill();
  ctx.strokeStyle = 'white';
  ctx.lineWidth = 1.5/layer.scale;
  ctx.stroke();

  const deleteHandle = getDeleteHandlePoint({ bx, by, bw, bh }, layer.scale);
  const deleteSize = Math.max(hs * 1.45, 9 / layer.scale);
  ctx.beginPath();
  ctx.arc(deleteHandle.x, deleteHandle.y, deleteSize, 0, Math.PI*2);
  ctx.fillStyle = '#e30613';
  ctx.fill();
  ctx.strokeStyle = 'white';
  ctx.lineWidth = 1.8/layer.scale;
  ctx.stroke();

  ctx.beginPath();
  ctx.strokeStyle = 'white';
  ctx.lineWidth = 2/layer.scale;
  ctx.lineCap = 'round';
  const crossSize = deleteSize * 0.42;
  ctx.moveTo(deleteHandle.x - crossSize, deleteHandle.y - crossSize);
  ctx.lineTo(deleteHandle.x + crossSize, deleteHandle.y + crossSize);
  ctx.moveTo(deleteHandle.x + crossSize, deleteHandle.y - crossSize);
  ctx.lineTo(deleteHandle.x - crossSize, deleteHandle.y + crossSize);
  ctx.stroke();

  ctx.restore();
}

// ============================================================
// THUMBNAIL
// ============================================================
function updateThumb() {
  const tc = document.getElementById('thumbCanvas0');
  const t = tc.getContext('2d');
  t.clearRect(0,0,80,80);
  t.drawImage(canvas, 0, 0, 80, 80);
}

// ============================================================
// ADD LAYERS
// ============================================================
function addImage(evt) {
  const file = evt.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = new Image();
    img.onload = () => {
      const pz = getPZ();
      const maxW = pz.w * 0.7, maxH = pz.h * 0.7;
      const ratio = Math.min(maxW/img.width, maxH/img.height, 1);
      saveHistory();
      const layer = {
        id: nextId++, type: 'image', img,
        x: pz.x + pz.w/2, y: pz.y + pz.h/2,
        w: img.width*ratio, h: img.height*ratio,
        rotation: 0, scale: 1, opacity: 1, blend: 'source-over',
        name: file.name.split('.')[0].substring(0,14),
        src: e.target.result,
        originalFileName: file.name
      };
      layers.push(layer);
      selectedId = layer.id;
      refreshUI();
      scheduleCurrentSideDraftSave();
      showToast(@json(__('site.constructor_image_added')));
    };
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
  evt.target.value = '';
  closeAddMenu();
}

function updateAiPromptCounter() {
  const input = document.getElementById('aiPromptInput');
  const counter = document.getElementById('aiPromptCounter');
  const btn = document.getElementById('aiGenerateBtn');
  const len = input ? input.value.trim().length : 0;
  if (counter) counter.textContent = `${len}/250`;
  if (btn) btn.disabled = len === 0;
}

function updateAiReferenceName() {
  const input = document.getElementById('aiReferenceInput');
  const target = document.getElementById('aiReferenceName');
  if (!input || !target) return;
  target.textContent = input.files && input.files[0] ? input.files[0].name : '';
}

function updateAiReferencePreview() {
  updateAiReferenceName();
  const input = document.getElementById('aiReferenceInput');
  const preview = document.getElementById('aiReferencePreview');
  const image = document.getElementById('aiReferencePreviewImg');
  const text = document.getElementById('aiReferencePreviewText');
  const file = input?.files?.[0];

  if (!preview || !image || !text) return;

  if (!file) {
    preview.classList.remove('visible');
    image.removeAttribute('src');
    text.textContent = '';
    return;
  }

  const reader = new FileReader();
  reader.onload = e => {
    image.src = e.target.result;
    text.textContent = file.name;
    preview.classList.add('visible');
  };
  reader.readAsDataURL(file);
}

function showAiPrintMessage(message, type = 'info') {
  const box = document.getElementById('aiPrintMessage');
  if (!box) return;
  box.textContent = message || '';
  box.classList.remove('error', 'success');
  if (type === 'error' || type === 'success') box.classList.add(type);
}

function showExternalAiMessage(message, type = 'info') {
  const box = document.getElementById('externalAiMessage');
  if (!box) return;
  box.textContent = message || '';
  box.classList.remove('error', 'success');
  if (type === 'error' || type === 'success') box.classList.add(type);
}

function buildExternalAiPrompt() {
  const userPrompt = document.getElementById('aiPromptInput')?.value.trim();
  const basePrompt = userPrompt || @json(__('site.constructor_external_ai_default_idea', ['product' => $productName]));

  return @json(__('site.constructor_external_ai_prompt_template', ['product' => $productName, 'idea' => '__IDEA__']))
    .replace('__IDEA__', basePrompt);
}

function showExternalAiPromptBox(prompt) {
  const box = document.getElementById('externalAiPromptBox');
  if (!box) return;
  box.value = prompt;
  box.classList.add('visible');
}

async function copyExternalAiPrompt() {
  const prompt = buildExternalAiPrompt();
  showExternalAiPromptBox(prompt);

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(prompt);
    } else {
      const fallback = document.getElementById('externalAiPromptBox');
      fallback.focus();
      fallback.select();
      document.execCommand('copy');
    }

    showExternalAiMessage(@json(__('site.constructor_external_ai_prompt_copied')), 'success');
    showToast(@json(__('site.constructor_external_ai_prompt_copied')));
  } catch (error) {
    const fallback = document.getElementById('externalAiPromptBox');
    fallback?.focus();
    fallback?.select();
    showExternalAiMessage(@json(__('site.constructor_external_ai_manual_copy')), 'success');
  }
}

async function openExternalAiChat() {
  window.open('https://chatgpt.com/', '_blank', 'noopener,noreferrer');
  await copyExternalAiPrompt();
}

function readAiReferenceImage() {
  const input = document.getElementById('aiReferenceInput');
  const file = input?.files?.[0];
  if (!file) return Promise.resolve(null);

  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = e => resolve(e.target.result);
    reader.onerror = () => reject(new Error('reference_read_failed'));
    reader.readAsDataURL(file);
  });
}

async function imageUrlToDataUrl(imageUrl) {
  const response = await fetch(normalizeGeneratedImageUrl(imageUrl), { headers: { 'Accept': 'image/*' } });
  if (!response.ok) throw new Error('image_fetch_failed');
  const blob = await response.blob();

  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = e => resolve(e.target.result);
    reader.onerror = () => reject(new Error('image_read_failed'));
    reader.readAsDataURL(blob);
  });
}

function normalizeGeneratedImageUrl(imageUrl) {
  const url = new URL(imageUrl, window.location.href);
  return url.origin === window.location.origin ? url.href : `${url.pathname}${url.search}${url.hash}`;
}

function addGeneratedImageLayer({ dataUrl, imageUrl, fileName, sourceId }) {
  const img = new Image();
  img.onload = () => {
    const pz = getPZ();
    const maxW = pz.w * 0.7, maxH = pz.h * 0.7;
    const ratio = Math.min(maxW / img.width, maxH / img.height, 1);
    saveHistory();
    const layer = {
      id: nextId++, type: 'image', img,
      x: pz.x + pz.w / 2, y: pz.y + pz.h / 2,
      w: img.width * ratio, h: img.height * ratio,
      rotation: 0, scale: 1, opacity: 1, blend: 'source-over',
      name: @json(__('site.constructor_ai_print')),
      src: dataUrl,
      originalFileName: fileName || 'ai-print.png',
      generatedPrintId: sourceId || null,
      generatedImageUrl: imageUrl || null
    };
    layers.push(layer);
    selectedId = layer.id;
    refreshUI();
    scheduleCurrentSideDraftSave();
    showAiPrintMessage(@json(__('site.constructor_ai_added')), 'success');
    showToast(@json(__('site.constructor_ai_added')));
  };
  img.onerror = () => showAiPrintMessage(@json(__('site.constructor_ai_load_error')), 'error');
  img.src = dataUrl;
}

function loadPendingAiPrint() {
  const raw = sessionStorage.getItem(AI_STUDIO_STORAGE_KEY);
  if (!raw) return;

  let pending;
  try {
    pending = JSON.parse(raw);
  } catch (error) {
    // Corrupt payload — discard so it doesn't keep blocking subsequent runs.
    sessionStorage.removeItem(AI_STUDIO_STORAGE_KEY);
    return;
  }

  if (!pending?.dataUrl) {
    sessionStorage.removeItem(AI_STUDIO_STORAGE_KEY);
    return;
  }

  // Only consume the handoff when product/variant match the current constructor.
  // Otherwise leave it in storage so the user is taken to the right page next time.
  if (pending.productId && Number(pending.productId) !== Number(constructorConfig.product.id)) return;
  if (pending.variantId && Number(pending.variantId) !== Number(constructorConfig.variant.id)) return;
  if (pending.side && pending.side !== constructorConfig.printArea.side) return;

  sessionStorage.removeItem(AI_STUDIO_STORAGE_KEY);

  addGeneratedImageLayer({
    dataUrl: pending.dataUrl,
    imageUrl: pending.imageUrl || null,
    fileName: pending.fileName || 'ai-print.png',
    sourceId: pending.generatedPrintId || null,
  });
}

async function handleAiGenerate() {
  const input = document.getElementById('aiPromptInput');
  const btn = document.getElementById('aiGenerateBtn');
  const prompt = input ? input.value.trim() : '';
  if (!prompt) {
    showAiPrintMessage(@json(__('site.constructor_ai_prompt_required')), 'error');
    return;
  }

  btn.disabled = true;
  btn.textContent = @json(__('site.constructor_ai_generating'));
  showAiPrintMessage(@json(__('site.constructor_ai_generating_message')));

  try {
    const referenceImage = await readAiReferenceImage();
    const response = await fetch(constructorConfig.routes.generatePrint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
      },
      body: JSON.stringify({
        prompt,
        reference_image: referenceImage,
      }),
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
      if (response.status === 422) {
        showAiPrintMessage(payload.message || @json(__('site.constructor_ai_validation_error')), 'error');
      } else if (response.status === 429) {
        showAiPrintMessage(@json(__('site.constructor_ai_daily_limit')), 'error');
      } else if (response.status === 503) {
        showAiPrintMessage(@json(__('site.constructor_ai_not_configured')), 'error');
      } else {
        showAiPrintMessage(@json(__('site.constructor_ai_failed')), 'error');
      }
      return;
    }

    const data = payload.data || {};
    const dataUrl = await imageUrlToDataUrl(data.image_url);
    addGeneratedImageLayer({
      dataUrl,
      imageUrl: data.image_url,
      fileName: data.asset?.file_name || 'ai-print.png',
      sourceId: data.id,
    });
  } catch (error) {
    showAiPrintMessage(@json(__('site.constructor_ai_failed')), 'error');
  } finally {
    btn.textContent = @json(__('site.constructor_ai_generate'));
    updateAiPromptCounter();
  }
}

function addText() {
  const pz = getPZ();
  saveHistory();
  const layer = {
    id: nextId++, type: 'text',
    text: @json(__('site.constructor_text')),
    fontSize: Math.round(canvas.width * 0.08),
    fontFamily: 'Syne',
    color: constructorConfig.variant.color?.toLowerCase() === 'black' ? '#ffffff' : '#000000',
    bold: false,
    x: pz.x + pz.w/2, y: pz.y + pz.h/2,
    rotation: 0, scale: 1, opacity: 1, blend: 'source-over',
    name: @json(__('site.constructor_text'))
  };
  layers.push(layer);
  selectedId = layer.id;
  refreshUI();
  scheduleCurrentSideDraftSave();
  document.getElementById('textInput').value = layer.text;
  startInlineTextEditing(layer);
}

function addShape(type) {
  const pz = getPZ();
  saveHistory();
  const r = pz.w * 0.15;
  const colors = { rect: '#007aff', circle: '#ff3b5c', star: '#f59e0b' };
  const layer = {
    id: nextId++, type,
    w: r*2, h: r*1.2, r,
    color: colors[type] || '#007aff',
    x: pz.x + pz.w/2, y: pz.y + pz.h/2,
    rotation: 0, scale: 1, opacity: 1, blend: 'source-over',
    name: type === 'rect' ? @json(__('site.constructor_shape')) : type === 'circle' ? @json(__('site.constructor_circle')) : @json(__('site.constructor_star'))
  };
  layers.push(layer);
  selectedId = layer.id;
  refreshUI();
  scheduleCurrentSideDraftSave();
}

// ============================================================
// UI UPDATE
// ============================================================
function refreshUI() {
  updateLayersList();
  updateRightPanel();
  renderAll();
}

function updateLayersList() {
  const list = document.getElementById('layersList');
  const empty = document.getElementById('layersEmpty');
  document.getElementById('layerCnt').textContent = layers.length;
  list.querySelectorAll('.layer-item').forEach(el => el.remove());

  if (layers.length === 0) { empty.style.display='block'; return; }
  empty.style.display='none';

  [...layers].reverse().forEach(layer => {
    const div = document.createElement('div');
    div.className = 'layer-item' + (layer.id === selectedId ? ' selected' : '');
    const icons = { image:'🖼', text:'T', rect:'▭', circle:'○', star:'★' };
    const icon = document.createElement('span');
    icon.className = 'layer-icon';
    icon.textContent = icons[layer.type] || '□';
    const name = document.createElement('span');
    name.className = 'layer-name';
    name.textContent = layer.name || '';
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'layer-del';
    remove.textContent = '✕';
    remove.setAttribute('aria-label', @json(__('site.constructor_remove_layer')));
    remove.addEventListener('click', event => deleteLayer(layer.id, event));
    div.append(icon, name, remove);
    div.addEventListener('click', () => {
      selectedId = layer.id;
      refreshUI();
      if (mobileActiveTab === 'layers') mobileSwitchTab('props');
    });
    list.appendChild(div);
  });
}

function updateRightPanel() {
  const sel = layers.find(l => l.id === selectedId);
  const textPanel = document.getElementById('textPanel');
  document.getElementById('transformPanel').style.display = sel ? 'block' : 'none';

  if (!sel) {
    textPanel.hidden = true;
    return;
  }

  textPanel.hidden = sel.type !== 'text';

  if (sel.type === 'text') {
    document.getElementById('textInput').value = sel.text;
    document.getElementById('fontSel').value = sel.fontFamily;
    document.getElementById('fontSizeR').value = sel.fontSize;
    document.getElementById('fsVal').textContent = sel.fontSize;
    document.getElementById('textColorPick').value = sel.color;
    document.getElementById('textColorHex').value = sel.color;
    document.getElementById('boldBtn').style.fontWeight = sel.bold ? '800' : '400';
    document.getElementById('boldBtn').style.borderColor = sel.bold ? 'var(--accent)' : '';
  }

  document.getElementById('rotR').value = sel.rotation;
  document.getElementById('rotVal').textContent = Math.round(sel.rotation);
  document.getElementById('scaleR').value = Math.round(sel.scale * 100);
  document.getElementById('scaleVal').textContent = Math.round(sel.scale*100);
  document.getElementById('opR').value = Math.round(sel.opacity * 100);
  document.getElementById('opVal').textContent = Math.round(sel.opacity*100);
  document.getElementById('blendSel').value = sel.blend || 'source-over';
}

function updateSelectedText() {
  const sel = layers.find(l => l.id === selectedId);
  if (!sel || sel.type !== 'text') return;
  saveHistory('text:' + sel.id + ':' + (document.activeElement?.id || 'input'));
  sel.text = document.getElementById('textInput').value;
  sel.fontFamily = document.getElementById('fontSel').value;
  sel.fontSize = parseInt(document.getElementById('fontSizeR').value);
  sel.color = document.getElementById('textColorPick').value;
  sel.name = sel.text.substring(0,14) || @json(__('site.constructor_text'));
  document.getElementById('textColorHex').value = sel.color;
  updateLayersList();
  renderAll();
  scheduleCurrentSideDraftSave();
}

function canvasToWrapPoint(x, y) {
  const canvasRect = canvas.getBoundingClientRect();
  const wrapRect = document.getElementById('canvasWrap').getBoundingClientRect();
  return {
    x: (canvasRect.left - wrapRect.left) + x * (canvasRect.width / canvas.width),
    y: (canvasRect.top - wrapRect.top) + y * (canvasRect.height / canvas.height),
  };
}

function syncInlineEditorToLayer(layer, editor) {
  const bounds = getSelectionBounds(layer);
  const center = canvasToWrapPoint(layer.x, layer.y);
  const width = Math.max(72, bounds.bw * layer.scale * (canvas.getBoundingClientRect().width / canvas.width));
  const height = Math.max(34, bounds.bh * layer.scale * (canvas.getBoundingClientRect().height / canvas.height));

  editor.style.left = `${center.x - width / 2}px`;
  editor.style.top = `${center.y - height / 2}px`;
  editor.style.width = `${width}px`;
  editor.style.height = `${height}px`;
  editor.style.font = `${layer.bold ? '700 ' : ''}${layer.fontSize * layer.scale * (canvas.getBoundingClientRect().height / canvas.height)}px ${layer.fontFamily}`;
  editor.style.color = layer.color;
  editor.style.transform = `rotate(${layer.rotation}deg)`;
  editor.style.transformOrigin = 'center';
}

function finishInlineTextEditing({ cancel = false } = {}) {
  if (!inlineTextEditor) return;

  const layer = layers.find(l => l.id === Number(inlineTextEditor.dataset.layerId));
  if (layer && cancel) {
    layer.text = inlineTextOriginal;
    layer.name = layer.text.substring(0, 14) || @json(__('site.constructor_text'));
  }

  const editor = inlineTextEditor;
  inlineTextEditor = null; // Removing a focused textarea also fires blur.
  editor.remove();
  inlineTextOriginal = '';
  refreshUI();
  scheduleCurrentSideDraftSave();
}

function startInlineTextEditing(layer) {
  if (!layer || layer.type !== 'text') return;
  finishInlineTextEditing();

  selectedId = layer.id;
  inlineTextOriginal = layer.text;
  const editor = document.createElement('textarea');
  editor.className = 'inline-text-editor';
  editor.dataset.layerId = String(layer.id);
  editor.value = layer.text;
  editor.rows = 1;
  editor.spellcheck = false;
  editor.setAttribute('aria-label', @json(__('site.constructor_text')));
  document.getElementById('canvasWrap').appendChild(editor);
  inlineTextEditor = editor;

  syncInlineEditorToLayer(layer, editor);
  renderAll();

  let inlineHistorySaved = false;
  editor.addEventListener('input', () => {
    if (!inlineHistorySaved) { saveHistory(); inlineHistorySaved = true; }
    layer.text = editor.value;
    layer.name = layer.text.substring(0, 14) || @json(__('site.constructor_text'));
    document.getElementById('textInput').value = layer.text;
    updateLayersList();
    syncInlineEditorToLayer(layer, editor);
    renderAll();
  });
  editor.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      event.preventDefault();
      finishInlineTextEditing({ cancel: true });
    }
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      finishInlineTextEditing();
    }
  });
  editor.addEventListener('blur', () => finishInlineTextEditing());
  editor.focus();
  editor.select();
}

function beginInlineTextEditingFromEvent(event) {
  const [x, y] = getCanvasPos(event);
  const layer = getLayerAt(x, y);
  if (!layer || layer.type !== 'text') return;

  event.preventDefault();
  startInlineTextEditing(layer);
}

function syncTxtColor() {
  const val = document.getElementById('textColorHex').value;
  if (/^#[0-9a-fA-F]{6}$/.test(val)) {
    document.getElementById('textColorPick').value = val;
    updateSelectedText();
  }
}

function toggleBold() {
  const sel = layers.find(l => l.id === selectedId);
  if (!sel || sel.type !== 'text') return;
  saveHistory();
  sel.bold = !sel.bold;
  document.getElementById('boldBtn').style.fontWeight = sel.bold ? '800' : '400';
  document.getElementById('boldBtn').style.borderColor = sel.bold ? 'var(--accent)' : '';
  renderAll();
  scheduleCurrentSideDraftSave();
}

function updateTransform(prop, val) {
  const sel = layers.find(l => l.id === selectedId);
  if (!sel) return;
  if (sel[prop] === val) return;
  saveHistory('transform:' + sel.id + ':' + prop);
  sel[prop === 'blend' ? 'blend' : prop] = val;
  renderAll();
  scheduleCurrentSideDraftSave();
}

function deleteLayer(id, e) {
  if (e) e.stopPropagation();
  saveHistory();
  layers = layers.filter(l => l.id !== id);
  if (selectedId === id) selectedId = layers.length ? layers[layers.length-1].id : null;
  refreshUI();
  scheduleCurrentSideDraftSave();
}

function isTypingTarget(target) {
  if (!target) return false;
  const tagName = target.tagName;
  return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(tagName);
}

function deleteSelectedLayerFromKeyboard(event) {
  if (orderDialog.open || !['Delete', 'Backspace'].includes(event.key)) return;
  if (isTypingTarget(event.target)) return;
  if (!selectedId) return;

  event.preventDefault();
  deleteLayer(selectedId);
}

// DRAG, RESIZE & ROTATE INTERACTIONS
// ============================================================
let activeInteraction = null;

function getCanvasPos(e) {
  const rect = canvas.getBoundingClientRect();
  const touch = e.touches ? e.touches[0] : e;
  return [
    (touch.clientX - rect.left) * (canvas.width / rect.width),
    (touch.clientY - rect.top) * (canvas.height / rect.height)
  ];
}

function getLayerLocalPoint(layer, x, y) {
  const dx = x - layer.x, dy = y - layer.y;
  const cos = Math.cos(-layer.rotation * Math.PI/180);
  const sin = Math.sin(-layer.rotation * Math.PI/180);
  return [
    (dx*cos - dy*sin) / layer.scale,
    (dx*sin + dy*cos) / layer.scale
  ];
}

function getSelectionHit(layer, x, y) {
  const [lx, ly] = getLayerLocalPoint(layer, x, y);
  const bounds = getSelectionBounds(layer);
  const hitSize = HANDLE_HIT_SIZE / layer.scale * (canvas.width / Math.max(1, canvas.getBoundingClientRect().width));

  const deleteHandle = getDeleteHandlePoint(bounds, layer.scale);
  if (Math.hypot(lx - deleteHandle.x, ly - deleteHandle.y) <= hitSize * 1.1) {
    return { type: 'delete' };
  }

  const rotateX = bounds.bx + bounds.bw / 2;
  const rotateY = bounds.by - (ROTATE_HANDLE_OFFSET / layer.scale);
  if (Math.hypot(lx - rotateX, ly - rotateY) <= hitSize) {
    return { type: 'rotate' };
  }

  for (const handle of getSelectionHandlePoints(bounds)) {
    if (Math.hypot(lx - handle.x, ly - handle.y) <= hitSize) {
      return { type: 'resize', handle: handle.name };
    }
  }

  const insideX = lx >= bounds.bx - hitSize && lx <= bounds.bx + bounds.bw + hitSize;
  const insideY = ly >= bounds.by - hitSize && ly <= bounds.by + bounds.bh + hitSize;
  const nearLeft = Math.abs(lx - bounds.bx) <= hitSize && insideY;
  const nearRight = Math.abs(lx - (bounds.bx + bounds.bw)) <= hitSize && insideY;
  const nearTop = Math.abs(ly - bounds.by) <= hitSize && insideX;
  const nearBottom = Math.abs(ly - (bounds.by + bounds.bh)) <= hitSize && insideX;

  if (nearLeft && nearTop) return { type: 'resize', handle: 'tl' };
  if (nearRight && nearTop) return { type: 'resize', handle: 'tr' };
  if (nearRight && nearBottom) return { type: 'resize', handle: 'br' };
  if (nearLeft && nearBottom) return { type: 'resize', handle: 'bl' };
  if (nearTop) return { type: 'resize', handle: 't' };
  if (nearRight) return { type: 'resize', handle: 'r' };
  if (nearBottom) return { type: 'resize', handle: 'b' };
  if (nearLeft) return { type: 'resize', handle: 'l' };

  return null;
}

function getLayerAt(x, y) {
  for (let i = layers.length-1; i >= 0; i--) {
    const l = layers[i];
    const [lx, ly] = getLayerLocalPoint(l, x, y);
    let hw, hh;
    if (l.type === 'text') {
      ctx.font = layerFont(l);
      hw = ctx.measureText(l.text).width/2 + 12;
      hh = l.fontSize/2 + 10;
    } else if (l.type === 'image') { hw = l.w/2+6; hh = l.h/2+6; }
    else if (l.type === 'rect') { hw = l.w/2+6; hh = l.h/2+6; }
    else { hw = l.r+8; hh = l.r+8; }
    if (Math.abs(lx) < hw && Math.abs(ly) < hh) return l;
  }
  return null;
}

function interactionCursor(hit) {
  if (!hit) return null;
  if (hit.type === 'delete') return 'pointer';
  if (hit.type === 'rotate') return 'grab';
  if (['t', 'b'].includes(hit.handle)) return 'ns-resize';
  if (['l', 'r'].includes(hit.handle)) return 'ew-resize';
  if (['tl', 'br'].includes(hit.handle)) return 'nwse-resize';
  return 'nesw-resize';
}

function updateTransformControlsForLayer(layer) {
  const rot = document.getElementById('rotR');
  const rotVal = document.getElementById('rotVal');
  const scale = document.getElementById('scaleR');
  const scaleVal = document.getElementById('scaleVal');
  if (rot) rot.value = layer.rotation;
  if (rotVal) rotVal.textContent = Math.round(layer.rotation);
  if (scale) scale.value = Math.round(layer.scale * 100);
  if (scaleVal) scaleVal.textContent = Math.round(layer.scale * 100);
}

function beginCanvasInteraction(e) {
  const [x, y] = getCanvasPos(e);
  let hit = selectedId ? layers.find(l => l.id === selectedId) : null;
  let selectionHit = hit ? getSelectionHit(hit, x, y) : null;

  if (!selectionHit) hit = getLayerAt(x, y);
  if (hit) {
    selectedId = hit.id;
    if (!selectionHit) selectionHit = getSelectionHit(hit, x, y);

    if (selectionHit?.type === 'delete') {
      deleteLayer(hit.id);
      activeInteraction = null;
      canvas.style.cursor = 'default';
      return;
    }

    if (selectionHit?.type === 'resize') {
      const distance = Math.max(1, Math.hypot(x - hit.x, y - hit.y));
      activeInteraction = {
        type: 'resize',
        id: hit.id,
        startDistance: distance,
        startScale: hit.scale || 1,
      };
    } else if (selectionHit?.type === 'rotate' || e.altKey || e.metaKey) {
      activeInteraction = {
        type: 'rotate',
        id: hit.id,
        startAngle: Math.atan2(y - hit.y, x - hit.x) * 180/Math.PI,
        startRotation: hit.rotation || 0,
      };
    } else {
      activeInteraction = {
        type: 'move',
        id: hit.id,
        offX: x - hit.x,
        offY: y - hit.y,
      };
    }

    refreshUI();
    canvas.style.cursor = activeInteraction.type === 'move' ? 'grabbing' : interactionCursor(selectionHit) || 'grabbing';
  } else {
    selectedId = null;
    refreshUI();
  }
}

function updateCanvasInteraction(e) {
  const [x, y] = getCanvasPos(e);
  if (activeInteraction && selectedId) {
    const sel = layers.find(l => l.id === activeInteraction.id);
    if (!sel) return;
    if (!activeInteraction.started) {
      saveHistory();
      activeInteraction.started = true;
    }

    if (activeInteraction.type === 'move') {
      sel.x = x - activeInteraction.offX;
      sel.y = y - activeInteraction.offY;
    } else if (activeInteraction.type === 'resize') {
      const distance = Math.max(1, Math.hypot(x - sel.x, y - sel.y));
      sel.scale = Math.max(
        MIN_LAYER_SCALE,
        Math.min(MAX_LAYER_SCALE, activeInteraction.startScale * (distance / activeInteraction.startDistance))
      );
    } else if (activeInteraction.type === 'rotate') {
      const ang = Math.atan2(y - sel.y, x - sel.x) * 180/Math.PI;
      sel.rotation = activeInteraction.startRotation + (ang - activeInteraction.startAngle);
    }

    updateTransformControlsForLayer(sel);
    renderAll();
    return;
  }

  const selected = selectedId ? layers.find(l => l.id === selectedId) : null;
  const selectionHit = selected ? getSelectionHit(selected, x, y) : null;
  canvas.style.cursor = interactionCursor(selectionHit) || (getLayerAt(x, y) ? 'grab' : 'default');
}

function endCanvasInteraction() {
  const changed = !!activeInteraction?.started;
  activeInteraction = null;
  canvas.style.cursor = 'default';
  if (changed) scheduleCurrentSideDraftSave();
}

canvas.addEventListener('mousedown', beginCanvasInteraction);
canvas.addEventListener('mousemove', updateCanvasInteraction);
canvas.addEventListener('mouseup', endCanvasInteraction);
canvas.addEventListener('mouseleave', endCanvasInteraction);
canvas.addEventListener('dblclick', beginInlineTextEditingFromEvent);
document.addEventListener('keydown', deleteSelectedLayerFromKeyboard);

// Touch
let pinchGesture = null;
function pinchMetrics(touches) {
  const [a, b] = Array.from(touches);
  return { distance: Math.max(1, Math.hypot(b.clientX - a.clientX, b.clientY - a.clientY)),
    angle: Math.atan2(b.clientY - a.clientY, b.clientX - a.clientX) * 180 / Math.PI };
}
canvas.addEventListener('touchstart', e => {
  e.preventDefault();
  if (e.touches.length === 2) {
    const layer = layers.find(item => item.id === selectedId);
    if (!layer) return;
    endCanvasInteraction();
    saveHistory();
    pinchGesture = { id: layer.id, ...pinchMetrics(e.touches), scale: layer.scale, rotation: layer.rotation };
    return;
  }
  if (e.touches.length === 1) beginCanvasInteraction(e);
}, {passive:false});
canvas.addEventListener('touchmove', e => {
  e.preventDefault();
  if (pinchGesture && e.touches.length === 2) {
    const layer = layers.find(item => item.id === pinchGesture.id);
    if (!layer) return;
    const metrics = pinchMetrics(e.touches);
    layer.scale = Math.max(MIN_LAYER_SCALE, Math.min(MAX_LAYER_SCALE, pinchGesture.scale * metrics.distance / pinchGesture.distance));
    const angle = ((metrics.angle - pinchGesture.angle + 540) % 360) - 180;
    layer.rotation = ((pinchGesture.rotation + angle + 540) % 360) - 180;
    updateTransformControlsForLayer(layer);
    renderAll();
    return;
  }
  if (!pinchGesture && e.touches.length === 1) updateCanvasInteraction(e);
}, {passive:false});
function finishTouchGesture() {
  if (pinchGesture) {
    pinchGesture = null;
    scheduleCurrentSideDraftSave();
  }
  endCanvasInteraction();
}
canvas.addEventListener('touchend', finishTouchGesture);
canvas.addEventListener('touchcancel', finishTouchGesture);

// ============================================================
// HISTORY
// ============================================================
@include('constructor.partials.editor-tools')

// ============================================================
// ADD MENU
// ============================================================
function toggleAddMenu() {
  mobileSwitchTab(null);
  document.getElementById('addMenu').classList.toggle('open');
}
function closeAddMenu() {
  document.getElementById('addMenu').classList.remove('open');
}
document.addEventListener('click', e => {
  const menu = document.getElementById('addMenu');
  if (!menu.contains(e.target) && !e.target.closest('.add-btn') && !e.target.closest('.mobile-add-fab')) {
    menu.classList.remove('open');
  }
});

// ============================================================
// EXPORT
// ============================================================
function exportFull() {
  if (!canExport()) return;
  const prev = selectedId;
  selectedId = null;
  renderAll();
  const link = document.createElement('a');
  link.download = 'tshirt_design.png';
  link.href = canvas.toDataURL('image/png');
  link.click();
  selectedId = prev; renderAll();
  showToast(@json(__('site.constructor_saved')));
}

function exportPrintOnly() {
  if (!canExport()) return;
  const link = document.createElement('a');
  link.download = 'print_only.png';
  link.href = getPrintOnlyDataUrl();
  link.click();
  showToast(@json(__('site.constructor_print_saved')));
}

function getFullDataUrl() {
  const prev = selectedId;
  selectedId = null;
  renderAll();
  const dataUrl = canvas.toDataURL('image/png');
  selectedId = prev;
  renderAll();
  return dataUrl;
}

function drawLayerToContext(tc, layer, offsetX, offsetY) {
  tc.save();
  tc.globalAlpha = layer.opacity;
  tc.globalCompositeOperation = layer.blend || 'source-over';
  const cx = layer.x - offsetX, cy = layer.y - offsetY;
  tc.translate(cx, cy);
  tc.rotate(layer.rotation * Math.PI/180);
  tc.scale(layer.scale, layer.scale);
  if (layer.type === 'image' && layer.img) {
    tc.drawImage(layer.img, -layer.w/2, -layer.h/2, layer.w, layer.h);
  } else if (layer.type === 'text') {
    tc.font = layerFont(layer);
    tc.fillStyle = layer.color; tc.textAlign='center'; tc.textBaseline='middle';
    tc.fillText(layer.text, 0, 0);
  } else if (layer.type === 'rect') {
    tc.fillStyle = layer.color;
    roundRect(tc, -layer.w/2, -layer.h/2, layer.w, layer.h, 6); tc.fill();
  } else if (layer.type === 'circle') {
    tc.beginPath(); tc.arc(0,0,layer.r,0,Math.PI*2); tc.fillStyle=layer.color; tc.fill();
  } else if (layer.type === 'star') {
    drawStar(tc, 0, 0, layer.r, 5); tc.fillStyle=layer.color; tc.fill();
  }
  tc.restore();
}

function getMockupUrlForSide(side) {
  return side === 'back'
    ? (constructorConfig.variant?.mockup_back_url || constructorConfig.variant?.mockup_front_url)
    : constructorConfig.variant?.mockup_front_url;
}

const mockupImageCache = {};
function loadMockupForSide(side) {
  const url = getMockupUrlForSide(side);
  if (!url) return Promise.resolve(null);
  if (mockupImageCache[url]) return mockupImageCache[url];

  mockupImageCache[url] = new Promise(resolve => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = url;
  });

  return mockupImageCache[url];
}

function getPrintOnlyDataUrl() {
  return getPrintOnlyDataUrlForLayers(layers);
}

function getPrintOnlyDataUrlForLayers(layerList, side) {
  const pz = getPZ(side);
  const tmp = document.createElement('canvas');
  // Re-render text, shapes and original uploads at higher resolution.
  const factor = 4;
  tmp.width = pz.w * factor;
  tmp.height = pz.h * factor;
  const tc = tmp.getContext('2d');
  tc.scale(factor, factor);
  layerList.forEach(layer => drawLayerToContext(tc, layer, pz.x, pz.y));
  return tmp.toDataURL('image/png');
}

function serializeLayers(includeImageSrc = true) {
  return serializeLayerList(layers, includeImageSrc);
}

function serializeLayerList(layerList, includeImageSrc = true) {
  return layerList.map(layer => {
    const base = {
      id: String(layer.id),
      type: layer.type,
      name: layer.name,
      x: layer.x,
      y: layer.y,
      rotation: layer.rotation,
      scale: layer.scale,
      opacity: layer.opacity,
      blend: layer.blend || 'source-over',
    };

    if (layer.type === 'text') {
      return {
        ...base,
        text: layer.text,
        fontFamily: layer.fontFamily,
        fontSize: layer.fontSize,
        color: layer.color,
        bold: layer.bold,
      };
    }

    if (layer.type === 'image') {
      const imageLayer = {
        ...base,
        originalFileName: layer.originalFileName || layer.name,
        generatedPrintId: layer.generatedPrintId || null,
        generatedImageUrl: layer.generatedImageUrl || null,
        width: layer.w,
        height: layer.h,
      };

      if (includeImageSrc) imageLayer.src = layer.src || '';

      return imageLayer;
    }

    return {
      ...base,
      width: layer.w || null,
      height: layer.h || null,
      radius: layer.r || null,
      color: layer.color || null,
    };
  });
}

function collectAssets() {
  return collectLayerAssets(layers);
}

function collectLayerAssets(layerList) {
  return layerList
    .filter(layer => layer.type === 'image' && layer.src && layer.src.startsWith('data:'))
    .map(layer => ({
      layer_id: String(layer.id),
      file_name: layer.originalFileName || layer.name || 'image.png',
      data: layer.src,
    }));
}

// Images reopened from a saved draft are files, not data URLs; the order still
// needs their originals, so fetch them back as data URLs.
async function collectLayerAssetsForOrder(layerList) {
  const assets = collectLayerAssets(layerList);
  for (const layer of layerList) {
    if (layer.type !== 'image' || !layer.src || !layer.src.startsWith('/storage/design-drafts/')) continue;
    try {
      assets.push({
        layer_id: String(layer.id),
        file_name: layer.originalFileName || layer.name || 'image.png',
        data: await imageUrlToDataUrl(layer.src),
      });
    } catch (_) {
      // The print image is rendered from the canvas, so a missing original does not block the order.
    }
  }
  return assets;
}

async function getLayersForOrderSide(side) {
  const currentSide = constructorConfig.printArea?.side || 'front';
  if (side === currentSide) {
    await waitForLayerImages();
    return layers;
  }

  const draft = await readConstructorDraft(side);
  if (!Array.isArray(draft?.layers) || draft.layers.length === 0) return [];

  const sideLayers = draft.layers.map(layerFromDraft);
  await hydrateLayerImages(sideLayers);
  return sideLayers;
}

function getPrintAreaForSide(side) {
  return constructorConfig.printAreas?.[side] || {
    ...(constructorConfig.printArea || {}),
    side,
  };
}

async function getFullDataUrlForSideLayers(side, layerList) {
  const tmp = document.createElement('canvas');
  tmp.width = canvas.width;
  tmp.height = canvas.height;
  const tc = tmp.getContext('2d');
  const mockup = await loadMockupForSide(side);
  if (!mockup) throw new Error('mockup');

  tc.drawImage(mockup, 0, 0, tmp.width, tmp.height);

  layerList.forEach(layer => drawLayerToContext(tc, layer, 0, 0));

  return tmp.toDataURL('image/png');
}

async function buildOrderDesigns() {
  await saveCurrentSideDraft();

  const currentSide = constructorConfig.printArea?.side || 'front';
  const sides = ['front', 'back'];
  const sideLayers = {};

  for (const side of sides) {
    sideLayers[side] = await getLayersForOrderSide(side);
  }

  const designSides = sides.filter(side => sideLayers[side].some(visibleLayer));
  if (!designSides.length) throw new Error('empty');

  const designs = [];
  for (const side of designSides) {
    const layerList = sideLayers[side].filter(visibleLayer);
    if (!constructorConfig.printAreas[side]) throw new Error('unsupported');
    if (outsidePrintZone(layerList, getPZ(side))) {
      throw new Error(side === currentSide ? 'outside' : 'other_side');
    }
    const missingImage = layerList.find(layer => layer.type === 'image' && !layer.img);
    if (missingImage) throw new Error('images_loading');

    designs.push({
      side,
      canvas_json: {
        layers: serializeLayerList(layerList, false),
        print_area: getPrintAreaForSide(side),
      },
      preview_image: await getFullDataUrlForSideLayers(side, layerList),
      print_image: getPrintOnlyDataUrlForLayers(layerList, side),
      assets: await collectLayerAssetsForOrder(layerList),
    });
  }

  return designs;
}

let deliveryMap;
let deliveryMarker;
let deliveryMapInitialized = false;
const deliveryAreaPolygon = [
  [41.3970, 69.1300],
  [41.4210, 69.2450],
  [41.3950, 69.3700],
  [41.3350, 69.4050],
  [41.2450, 69.3600],
  [41.1900, 69.2550],
  [41.2200, 69.1450],
  [41.3000, 69.1050],
];

function deliveryAreaContains(lat, lng) {
  let inside = false;
  for (let i = 0, j = deliveryAreaPolygon.length - 1; i < deliveryAreaPolygon.length; j = i++) {
    const [yi, xi] = deliveryAreaPolygon[i];
    const [yj, xj] = deliveryAreaPolygon[j];
    const intersects = ((yi > lat) !== (yj > lat)) && (lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi);
    if (intersects) inside = !inside;
  }
  return inside;
}

function setDeliveryHint(message, isError = false) {
  const hint = document.getElementById('deliveryMapHint');
  hint.textContent = message;
  hint.style.color = isError ? 'var(--accent2)' : 'var(--muted)';
}

function setDeliveryPoint(lat, lng, resolveAddress = true) {
  document.getElementById('deliveryLat').value = lat.toFixed(7);
  document.getElementById('deliveryLng').value = lng.toFixed(7);

  if (deliveryMarker) {
    deliveryMarker.geometry.setCoordinates([lat, lng]);
  }
  if (deliveryMap) {
    deliveryMap.setCenter([lat, lng], Math.max(deliveryMap.getZoom(), 14));
  }

  if (!deliveryAreaContains(lat, lng)) {
    setDeliveryHint(@json(__('site.order_delivery_outside_tashkent')), true);
    return;
  }

  setDeliveryHint(@json(__('site.order_delivery_map_hint')));

  if (resolveAddress && window.ymaps?.geocode) {
    ymaps.geocode([lat, lng], { results: 1 }).then((result) => {
      const first = result.geoObjects.get(0);
      const address = first?.getAddressLine?.();
      const addressInput = document.getElementById('customerAddress');
      if (address && !addressInput.value.trim()) addressInput.value = address;
    }).catch(() => {});
  }
}

function initDeliveryMap() {
  if (deliveryMapInitialized) return;

  const mapElement = document.getElementById('deliveryMap');
  const center = constructorConfig.delivery?.center || { lat: 41.2995, lng: 69.2401 };

  if (!constructorConfig.delivery?.yandexMapsApiKey || !window.ymaps) {
    mapElement.hidden = true;
    setDeliveryHint(@json(__('site.editor_gps')), false);
    return;
  }

  deliveryMapInitialized = true;
  ymaps.ready(() => {
    deliveryMap = new ymaps.Map('deliveryMap', {
      center: [center.lat, center.lng],
      zoom: constructorConfig.delivery?.zoom || 12,
      controls: ['zoomControl', 'geolocationControl'],
    });
    deliveryMarker = new ymaps.Placemark([center.lat, center.lng], {}, { draggable: true });
    deliveryMap.geoObjects.add(deliveryMarker);
    deliveryMarker.events.add('dragend', () => {
      const [lat, lng] = deliveryMarker.geometry.getCoordinates();
      setDeliveryPoint(lat, lng);
    });
    deliveryMap.events.add('click', (event) => {
      const [lat, lng] = event.get('coords');
      setDeliveryPoint(lat, lng);
    });
    setDeliveryPoint(center.lat, center.lng, false);
    requestDeliveryLocation();
  });
}

function requestDeliveryLocation() {
  if (!navigator.geolocation) {
    setDeliveryHint(@json(__('site.order_gps_unavailable')), true);
    return;
  }

  setDeliveryHint(@json(__('site.order_gps_requesting')));
  navigator.geolocation.getCurrentPosition(
    (position) => setDeliveryPoint(position.coords.latitude, position.coords.longitude),
    () => setDeliveryHint(@json(__('site.order_gps_denied'))),
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
  );
}

const orderDialog = document.getElementById('orderDialog');
const orderForm = document.getElementById('orderForm');
const reviewCard = document.getElementById('reviewCard');
let reviewedDesigns = null;
let reviewId = 0;

async function openOrderDialog() {
  if (orderDialog.open) return;
  const requestId = ++reviewId;
  reviewedDesigns = null;
  document.getElementById('toast').classList.remove('show');
  finishInlineTextEditing();
  closeAddMenu();
  mobileSwitchTab(null);
  orderDialog.setAttribute('aria-labelledby', 'reviewTitle');
  reviewCard.hidden = false;
  orderForm.hidden = true;
  const images = document.getElementById('reviewImages');
  images.replaceChildren();
  const next = reviewCard.querySelector('.btn-primary');
  next.disabled = true;
  orderDialog.showModal();
  try {
    const designs = await buildOrderDesigns();
    if (!orderDialog.open || requestId !== reviewId) return;
    reviewedDesigns = designs;
    for (const design of designs) {
      const label = document.querySelector('#sideSelect option[value="' + design.side + '"]').textContent;
      const figure = document.createElement('figure');
      const image = new Image();
      image.src = design.preview_image;
      image.alt = label;
      const caption = document.createElement('figcaption');
      caption.textContent = label;
      figure.append(image, caption);
      images.append(figure);
    }
    next.disabled = false;
  } catch (error) {
    if (!orderDialog.open || requestId !== reviewId) return;
    closeOrderDialog();
    const messages = {
      mockup: @json(__('site.constructor_product_image_load_error')),
      unsupported: @json(__('site.editor_unsupported')),
      empty: @json(__('site.constructor_no_layers')),
      outside: @json(__('site.editor_overflow')),
      other_side: @json(__('site.editor_other')),
      images_loading: @json(__('site.constructor_images_loading')),
    };
    showToast(messages[error.message] || @json(__('site.order_error')));
  }
}

function showDelivery() {
  if (!reviewedDesigns) return;
  reviewCard.hidden = true;
  orderForm.hidden = false;
  orderDialog.setAttribute('aria-labelledby', 'deliveryTitle');
  document.getElementById('customerName').focus();
  initDeliveryMap();
}

function closeOrderDialog() {
  orderDialog.close();
}

orderDialog.addEventListener('close', () => {
  if (orderDialog.open) return;
  reviewedDesigns = null;
  document.getElementById('orderError').classList.remove('show');
});

async function submitOrderRequest(evt) {
  evt.preventDefault();
  const err = document.getElementById('orderError');
  err.classList.remove('show');
  const designs = reviewedDesigns;
  if (!designs || orderForm.hidden) return;

  const deliveryLat = document.getElementById('deliveryLat').value;
  const deliveryLng = document.getElementById('deliveryLng').value;
  const deliveryAddress = document.getElementById('customerAddress').value.trim();

  if (!deliveryAddress || !deliveryLat || !deliveryLng || !deliveryAreaContains(Number(deliveryLat), Number(deliveryLng))) {
    err.textContent = @json(__('site.order_delivery_required'));
    err.classList.add('show');
    return;
  }

  const payload = {
    customer_name: document.getElementById('customerName').value,
    customer_phone: document.getElementById('customerPhone').value,
    customer_comment: document.getElementById('customerComment').value,
    customer_city: document.getElementById('customerCity').value,
    customer_address: deliveryAddress,
    delivery_lat: deliveryLat,
    delivery_lng: deliveryLng,
    product_id: constructorConfig.product.id,
    variant_id: constructorConfig.variant.id,
    quantity: 1,
    designs,
  };

  const submit = orderForm.querySelector('[type=submit]');
  if (submit.disabled) return;
  submit.disabled = true;
  try {
    await sendOrder(payload, err);
  } catch {
    err.textContent = @json(__('site.order_error'));
    err.classList.add('show');
  } finally {
    submit.disabled = false;
  }
}

async function sendOrder(payload, err) {
  const response = await fetch(constructorConfig.routes.storeOrderRequest, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    },
    body: JSON.stringify(payload),
  });

  if (!response.ok) {
    let message = '{{ __('site.order_error') }}';
    try {
      const errorPayload = await response.json();
      const firstError = Object.values(errorPayload.errors || {}).flat()[0];
      if (firstError) message = firstError;
      console.error('Order request failed', response.status, errorPayload);
    } catch (error) {
      console.error('Order request failed', response.status, error);
    }
    err.textContent = message;
    err.classList.add('show');
    return;
  }

  clearConstructorDrafts();
  setActiveServerDraftId(null);
  window.location.href = constructorConfig.routes.success;
}

async function exportLayers() {
  if (!canExport()) return;
  const files = layers.map(layer => ({
    name: layer.name, url: getPrintOnlyDataUrlForLayers([layer])
  }));
  for (const [i, file] of files.entries()) {
    await new Promise(res => setTimeout(() => {
      const link = document.createElement('a');
      link.download = `layer_${i+1}_${file.name}.png`;
      link.href = file.url;
      link.click(); res();
    }, i * 350));
  }
  showToast(@json(__('site.constructor_layers_saved', ['count' => '__COUNT__'])).replace('__COUNT__', layers.length));
}

// ============================================================
// TOAST
// ============================================================
let toastTmr;
function showToast(msg) {
  clearTimeout(toastTmr);
  const t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  toastTmr = setTimeout(() => t.classList.remove('show'), 2200);
}

// ============================================================
// MOBILE TAB SWITCHING
// ============================================================
let mobileActiveTab = null;

function mobileSyncAiPanel(open) {
  const panel = document.getElementById('aiPrintPanel');
  const desktopMount = document.getElementById('desktopAiPrintMount');
  const mobileMount = document.getElementById('mobileAiPrintMount');
  if (!panel || !desktopMount || !mobileMount) return;

  if (open && ( @json($miniApp) || window.innerWidth <= 980)) {
    mobileMount.appendChild(panel);
  } else {
    desktopMount.appendChild(panel);
  }
}

function mobileSwitchTab(tab) {
  const panelRight = document.querySelector('.panel-right');
  const variantsPanel = document.getElementById('mobileVariantsPanel');
  const aiPanel = document.getElementById('mobileAiPrintPanel');
  const tabMap = { layers: 'mTabLayers', props: 'mTabProps', ai: 'mTabAi', variants: 'mTabVariants' };

  // Deactivate all tabs
  Object.values(tabMap).forEach(id => document.getElementById(id)?.classList.remove('active'));

  // Toggle: tap same tab → close
  if (!tab || mobileActiveTab === tab) {
    mobileActiveTab = null;
    panelRight.classList.remove('mobile-open');
    variantsPanel.classList.remove('mobile-open');
    aiPanel.classList.remove('mobile-open');
    mobileSyncAiPanel(false);
    return;
  }

  closeAddMenu();
  if (tab !== 'ai') mobileSyncAiPanel(false);
  mobileActiveTab = tab;
  panelRight.scrollTop = 0;
  panelRight.classList.remove('mobile-open');
  variantsPanel.classList.remove('mobile-open');
  aiPanel.classList.remove('mobile-open');

  if (tab === 'layers' || tab === 'props') {
    document.getElementById(tabMap[tab])?.classList.add('active');
    panelRight.dataset.editorTab = tab;
    panelRight.classList.add('mobile-open');
    if (tab === 'layers') {
      setTimeout(() => {
        document.getElementById('layersList')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }, 60);
    }
  } else if (tab === 'ai') {
    document.getElementById('mTabAi')?.classList.add('active');
    mobileSyncAiPanel(true);
    aiPanel.classList.add('mobile-open');
  } else if (tab === 'variants') {
    document.getElementById('mTabVariants')?.classList.add('active');
    variantsPanel.classList.add('mobile-open');
  }
}

// Close mobile panels when user taps on the canvas
canvas.addEventListener('touchend', () => {
  if (mobileActiveTab) mobileSwitchTab(null);
}, { passive: true });

// ============================================================
// INIT
// ============================================================
function formatUzPhone(value) {
  let digits = String(value || '').replace(/\D/g, '');
  if (digits.startsWith('998')) digits = digits.slice(3);
  if (digits.startsWith('8')) digits = digits.slice(1);
  digits = digits.slice(0, 9);

  let result = '+998';
  if (digits.length > 0) result += ' ' + digits.slice(0, 2);
  if (digits.length > 2) result += ' ' + digits.slice(2, 5);
  if (digits.length > 5) result += ' ' + digits.slice(5, 7);
  if (digits.length > 7) result += ' ' + digits.slice(7, 9);
  return result;
}

function setupPhoneMask() {
  const input = document.getElementById('customerPhone');
  if (!input) return;

  input.addEventListener('focus', () => {
    if (!input.value) input.value = '+998 ';
  });
  input.addEventListener('input', () => {
    input.value = formatUzPhone(input.value);
  });
}

setupPhoneMask();
document.getElementById('orderForm').addEventListener('submit', submitOrderRequest);
document.getElementById('sideName').textContent = document.getElementById('sideSelect').selectedOptions[0].textContent;
loadProductMockup();
resizeCanvas();
// ============================================================
// SERVER DRAFTS (saved to the user's account)
// ============================================================
function activeServerDraftKey() {
  return 'printlab.activeServerDraft:' + (constructorConfig.product?.id || 'product');
}

function getActiveServerDraftId() {
  try { return Number(sessionStorage.getItem(activeServerDraftKey())) || null; } catch (_) { return null; }
}

function setActiveServerDraftId(id) {
  try {
    if (id) sessionStorage.setItem(activeServerDraftKey(), String(id));
    else sessionStorage.removeItem(activeServerDraftKey());
  } catch (_) {}
}

// Opening ?draft=ID copies the saved sides into the local autosave, so side and
// variant switches keep working as before. The parameter is then removed from
// the address, otherwise a reload would discard edits made since opening.
async function applyServerDraftFromConfig() {
  const draft = constructorConfig.draft;
  if (!draft?.id) return;

  for (const side of ['front', 'back']) {
    const saved = draft.sides?.[side];
    const payload = {
      canvasSize: saved?.canvasSize || LOGICAL_CANVAS_SIZE,
      layers: Array.isArray(saved?.layers) ? saved.layers : [],
      selectedId: null,
    };
    const key = constructorDraftKey(side);
    try {
      await draftPut(key, payload);
    } catch (_) {
      try { sessionStorage.setItem(key, JSON.stringify(payload)); } catch (_) {}
    }
  }

  setActiveServerDraftId(draft.id);
  const url = new URL(window.location.href);
  url.searchParams.delete('draft');
  window.history.replaceState(window.history.state, '', url.toString());
}

let serverDraftSaving = false;
async function saveDraftToServer() {
  if (serverDraftSaving) return;
  if (!constructorConfig.isAuthenticated) {
    showToast(@json(__('site.drafts_login_required')));
    if (!@json($miniApp)) setTimeout(() => { window.location.href = constructorConfig.routes.login; }, 1200);
    return;
  }

  const button = document.getElementById('editorSaveDraft');
  serverDraftSaving = true;
  if (button) button.disabled = true;
  showToast(@json(__('site.drafts_saving')));

  try {
    await saveCurrentSideDraft();
    const sides = {};
    let previewSide = null;
    let previewLayers = null;
    for (const side of ['front', 'back']) {
      const sideLayers = await getLayersForOrderSide(side);
      if (!constructorConfig.printAreas?.[side] && sideLayers.length === 0) continue;
      sides[side] = { canvasSize: LOGICAL_CANVAS_SIZE, layers: serializeLayerList(sideLayers, true) };
      if (!previewSide && sideLayers.some(visibleLayer)) {
        previewSide = side;
        previewLayers = sideLayers;
      }
    }

    if (!previewSide) {
      showToast(@json(__('site.drafts_empty')));
      return;
    }

    let previewImage = null;
    try {
      previewImage = await getDraftPreviewDataUrl(previewSide, previewLayers);
    } catch (_) {}

    const payload = {
      product_id: constructorConfig.product.id,
      variant_id: constructorConfig.variant?.id || null,
      sides,
      preview_image: previewImage,
    };

    let response = await sendDraftRequest(getActiveServerDraftId(), payload);
    if (response.status === 404 && getActiveServerDraftId()) {
      // The draft was deleted elsewhere: save this work as a new one.
      setActiveServerDraftId(null);
      response = await sendDraftRequest(null, payload);
    }

    if (response.status === 401 || response.status === 419) {
      showToast(@json(__('site.drafts_login_required')));
      return;
    }

    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
      const message = body.message || Object.values(body.errors || {}).flat()[0];
      showToast(message || @json(__('site.drafts_save_error')));
      return;
    }

    setActiveServerDraftId(body.data?.id);
    showToast(@json(__('site.drafts_saved')));
  } catch (error) {
    console.warn('Server draft save failed', error);
    showToast(@json(__('site.drafts_save_error')));
  } finally {
    serverDraftSaving = false;
    if (button) button.disabled = false;
  }
}

function sendDraftRequest(id, payload) {
  return fetch(id ? `${constructorConfig.routes.drafts}/${id}` : constructorConfig.routes.drafts, {
    method: id ? 'PUT' : 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    },
    body: JSON.stringify(payload),
  });
}

// A small JPEG keeps the list light; the editor reloads the full layers anyway.
async function getDraftPreviewDataUrl(side, layerList) {
  const full = new Image();
  full.src = await getFullDataUrlForSideLayers(side, layerList);
  await full.decode();
  const size = 480;
  const tmp = document.createElement('canvas');
  tmp.width = size;
  tmp.height = size;
  const tc = tmp.getContext('2d');
  tc.fillStyle = '#ffffff';
  tc.fillRect(0, 0, size, size);
  tc.drawImage(full, 0, 0, size, size);
  return tmp.toDataURL('image/jpeg', 0.85);
}

// Restore draft first, THEN apply pending AI print on top: otherwise the AI
// layer can be added and immediately wiped out when the draft restore replaces
// the in-memory layers array.
async function restoreCurrentSideDraftThenLoadPendingAiPrint() {
  try {
    await applyServerDraftFromConfig();
    await restoreCurrentSideDraft();
  } finally {
    loadPendingAiPrint();
  }
}
restoreCurrentSideDraftThenLoadPendingAiPrint();
</script>
</body>
</html>
