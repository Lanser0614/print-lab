@php
    $tabs = [
        'home' => ['label' => __('site.pwa_tab_home'), 'path' => 'M3 10l9-7 9 7v10h-6v-6H9v6H3z'],
        'catalog' => ['label' => __('site.pwa_tab_catalog'), 'path' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
        'studio' => ['label' => __('site.mini_studio'), 'path' => 'M12 3l2.4 6.6L21 12l-6.6 2.4L12 21l-2.4-6.6L3 12l6.6-2.4z'],
        'orders' => ['label' => __('site.mini_orders'), 'path' => 'M4 8h16l1 13H3z M8 8V6a4 4 0 018 0v2'],
        'profile' => ['label' => __('site.pwa_tab_account'), 'path' => 'M12 12a4 4 0 100-8 4 4 0 000 8z M4 21v-2a8 8 0 0116 0v2'],
    ];
    $tabUrl = fn ($tab) => route('mini-app.show', ['screen' => $tab], false);
    $featured = $products->first();
    $visibleProducts = $screen === 'home' ? $products->take(4) : $products;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f7f9">
    <title>PrintLab — {{ $tabs[$screen]['label'] }}</title>
    @include('partials.telegram-mini-app')
    <style>
        * { box-sizing: border-box; }
        :root { font: 16px/1.45 system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #1e2025; background: #eceef2; }
        body { margin: 0; }
        a { color: inherit; text-decoration: none; }
        .mini-shell { width: min(100%, 560px); margin: auto; min-height: 100dvh; background: #f6f7f9; padding-bottom: calc(86px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px))); }
        .mini-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: calc(12px + env(safe-area-inset-top)) 18px 12px; background: #fff; border-bottom: 1px solid #e8e9ed; }
        .mini-brand { font-size: 25px; letter-spacing: -1.1px; font-weight: 850; }
        .mini-brand span { color: #e30613; }
        .mini-lang { display: flex; gap: 4px; background: #f0f1f4; padding: 3px; border-radius: 10px; }
        .mini-lang a { padding: 7px 10px; font-size: 13px; font-weight: 700; border-radius: 8px; }
        .mini-lang a[aria-current] { background: white; }
        .mini-content { padding: 18px 16px; }
        .mini-content h1 { font-size: 25px; line-height: 1.2; margin: 0 0 8px; letter-spacing: -.5px; }
        .mini-content h2 { font-size: 19px; line-height: 1.25; margin: 0; }
        .mini-muted { color: #626773; font-size: 14px; margin: 0 0 14px; }
        .mini-demo { margin: 0 0 12px; font-size: 12px; color: #61656e; }
        .mini-hero { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr); align-items: center; gap: 8px; padding: 20px 16px; border-radius: 20px; background: #22252c; color: white; }
        .mini-hero img { width: 100%; height: 152px; object-fit: contain; }
        .mini-hero p { color: #d9dce3; font-size: 14px; margin: 8px 0 16px; }
        .mini-btn { min-height: 44px; display: inline-flex; justify-content: center; align-items: center; padding: 10px 14px; border-radius: 12px; background: #e30613; color: white; font-weight: 750; font-size: 14px; text-align: center; }
        .mini-btn.secondary { background: #f0f1f4; color: #22252c; }
        .mini-section { margin-top: 24px; }
        .mini-section-title { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
        .mini-section-title a { color: #d60511; font-size: 13px; font-weight: 700; }
        .mini-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .mini-card { min-width: 0; border-radius: 16px; background: white; border: 1px solid #e8e9ed; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
        .mini-card img { display: block; width: 100%; aspect-ratio: 1; object-fit: contain; border-radius: 10px; background: #f3f4f6; }
        .mini-card strong { font-size: 14px; overflow-wrap: anywhere; }
        .mini-card .mini-btn { margin-top: auto; }
        .mini-price { font-size: 13px; color: #626773; }
        .mini-card-wide { padding: 16px; background: white; border: 1px solid #e8e9ed; border-radius: 16px; margin-bottom: 12px; }
        .mini-card-wide p { margin: 6px 0; }
        .mini-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; }
        .mini-nav { position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: min(100%, 560px); display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); padding: 8px 6px calc(8px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px))); background: white; border-top: 1px solid #e5e6e9; z-index: 20; }
        .mini-nav a { min-height: 48px; display: grid; justify-items: center; align-content: center; gap: 3px; border-radius: 12px; font-size: 10px; color: #61656e; font-weight: 650; }
        .mini-nav a[aria-current] { background: #fff0f1; color: #d60511; }
        .mini-nav svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .mini-drafts { display: grid; gap: 10px; margin-bottom: 20px; }
        .mini-draft { display: grid; grid-template-columns: 72px minmax(0, 1fr); gap: 12px; align-items: center; padding: 10px; background: white; border: 1px solid #e8e9ed; border-radius: 16px; }
        .mini-draft img, .mini-draft .mini-draft-thumb { width: 72px; height: 72px; object-fit: contain; border-radius: 10px; background: #f3f4f6; }
        .mini-draft strong { display: block; font-size: 14px; overflow-wrap: anywhere; }
        .mini-draft .mini-muted { margin: 2px 0 8px; font-size: 12px; }
        .mini-draft-actions { display: flex; gap: 6px; }
        .mini-draft-actions form { margin: 0; }
        .mini-draft-actions .mini-btn { min-height: 34px; padding: 6px 12px; font-size: 13px; border: 0; cursor: pointer; font-family: inherit; }
        a:focus-visible { outline: 2px solid #e30613; outline-offset: 2px; }
        @media (max-width: 360px) { .mini-content { padding-inline: 12px; } .mini-grid { gap: 8px; } .mini-card { padding: 8px; } .mini-hero { padding: 16px 12px; } }
    </style>
</head>
<body>
<div class="mini-shell" data-printlab-mini-app>
    <header class="mini-header">
        <a class="mini-brand" href="{{ $tabUrl('home') }}">Print<span>Lab</span></a>
        <nav class="mini-lang" aria-label="{{ __('site.mini_language') }}">
            @foreach (['ru' => 'RU', 'uz' => 'UZ'] as $locale => $label)
                <a href="{{ route('mini-app.show', ['locale' => $locale, 'screen' => $screen], false) }}" @if(app()->getLocale() === $locale) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </header>
    <main class="mini-content" data-screen="{{ $screen }}">
        @if($isDemo)<p class="mini-demo">{{ __('site.mini_demo') }}</p>@endif
        @if($screen === 'home')
            <section class="mini-hero">
                <div>
                    <h1>{{ __('site.mini_hero_title') }}</h1>
                    <p>{{ __('site.mini_hero_text') }}</p>
                    <a class="mini-btn" href="{{ $tabUrl('studio') }}">{{ __('site.mini_create') }}</a>
                </div>
                @if($featured)
                    <img src="{{ $featured->variants->first()->mockup_front_url }}" alt="{{ $featured->localizedName() }}">
                @endif
            </section>
        @elseif($screen === 'catalog' || $screen === 'studio')
            <h1>{{ $tabs[$screen]['label'] }}</h1>
            @if($screen === 'studio')
                @if($drafts->isNotEmpty())
                    <section class="mini-section" aria-labelledby="mini-drafts-title">
                        <div class="mini-section-title"><h2 id="mini-drafts-title">{{ __('site.drafts_title') }}</h2></div>
                        <div class="mini-drafts">
                            @foreach($drafts as $draft)
                                <article class="mini-draft">
                                    @if($draft->preview_url)
                                        <img loading="lazy" src="{{ $draft->preview_url }}" alt="">
                                    @else
                                        <span class="mini-draft-thumb" aria-hidden="true"></span>
                                    @endif
                                    <div>
                                        <strong>{{ $draft->displayTitle() }}</strong>
                                        <p class="mini-muted">{{ __('site.drafts_updated', ['date' => $draft->updated_at->format('d.m.Y H:i')]) }}</p>
                                        <div class="mini-draft-actions">
                                            <a class="mini-btn" href="{{ route('mini-app.editor', $draft->editorParameters(), false) }}">{{ __('site.drafts_open') }}</a>
                                            <form method="POST" action="{{ route('design-drafts.destroy', $draft, false) }}" onsubmit="return confirm(@js(__('site.drafts_delete_confirm')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="mini-btn secondary">{{ __('site.drafts_delete') }}</button>
                                            </form>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif
            <p class="mini-muted">{{ __('site.mini_select_product') }}</p>
        @endif

        @if(in_array($screen, ['home', 'catalog', 'studio'], true))
            <section class="{{ $screen === 'home' ? 'mini-section' : '' }}">
                @if($screen === 'home')
                    <div class="mini-section-title"><h2>{{ __('site.pwa_tab_catalog') }}</h2><a href="{{ $tabUrl('catalog') }}">{{ __('site.mini_all') }}</a></div>
                @endif
                <div class="mini-grid">
                    @forelse($visibleProducts as $product)
                        @php
                            $variant = $product->variants->first();
                            $side = $variant->printAreas->contains('side', 'front') ? 'front' : $variant->printAreas->first()->side;
                            $params = ['product' => $product, 'variant' => $variant->id, 'side' => $side];
                        @endphp
                        <article class="mini-card">
                            <img loading="lazy" src="{{ $variant->mockup_front_url }}" alt="{{ $product->localizedName() }}">
                            <strong>{{ $product->localizedName() }}</strong>
                            <span class="mini-price">{{ number_format($product->base_price + $variant->price_modifier, 0, '.', ' ') }} UZS</span>
                            <a class="mini-btn" href="{{ route('mini-app.editor', $params, false) }}">{{ __('site.mini_create') }}</a>
                            <a class="mini-btn secondary" href="{{ route('mini-app.ai-studio', $params, false) }}">AI Studio</a>
                        </article>
                    @empty
                        <p class="mini-muted">{{ __('site.mini_no_products') }}</p>
                    @endforelse
                </div>
            </section>
        @elseif($screen === 'orders')
            <h1>{{ __('site.mini_orders') }}</h1>
            @forelse($orders as $order)
                <article class="mini-card-wide">
                    <strong>#{{ $order->id }} · {{ $order->status->label() }}</strong>
                    @foreach($order->items as $item)<p>{{ $item->product?->localizedName() }}</p>@endforeach
                    <p class="mini-muted">{{ $order->created_at?->format('d.m.Y H:i') }}</p>
                    <strong>{{ number_format($order->total_amount, 0, '.', ' ') }} {{ $order->currency }}</strong>
                </article>
            @empty
                <div class="mini-card-wide">
                    <p>{{ __('auth.no_orders') }}</p>
                    <a class="mini-btn" href="{{ $tabUrl('studio') }}">{{ __('site.mini_create') }}</a>
                </div>
            @endforelse
        @elseif($screen === 'profile')
            <h1>{{ __('site.pwa_tab_account') }}</h1>
            <article class="mini-card-wide">
                <h2>{{ $user->name }}</h2>
                @if($user->telegram_username)<p>{{ '@'.$user->telegram_username }}</p>@endif
                <p class="mini-muted">{{ $isDemo ? __('site.mini_demo') : 'Telegram' }}</p>
                <a class="mini-btn secondary" href="{{ $tabUrl('orders') }}">{{ __('site.mini_orders') }}</a>
            </article>
            @if($drafts->isNotEmpty())
                <section class="mini-section" aria-labelledby="mini-drafts-title">
                    <div class="mini-section-title"><h2 id="mini-drafts-title">{{ __('site.drafts_title') }}</h2></div>
                    <div class="mini-drafts">
                        @foreach($drafts as $draft)
                            <article class="mini-draft">
                                @if($draft->preview_url)
                                    <img loading="lazy" src="{{ $draft->preview_url }}" alt="">
                                @else
                                    <span class="mini-draft-thumb" aria-hidden="true"></span>
                                @endif
                                <div>
                                    <strong>{{ $draft->displayTitle() }}</strong>
                                    <p class="mini-muted">{{ __('site.drafts_updated', ['date' => $draft->updated_at->format('d.m.Y H:i')]) }}</p>
                                    <div class="mini-draft-actions">
                                        <a class="mini-btn" href="{{ route('mini-app.editor', $draft->editorParameters(), false) }}">{{ __('site.drafts_open') }}</a>
                                        <form method="POST" action="{{ route('design-drafts.destroy', $draft, false) }}" onsubmit="return confirm(@js(__('site.drafts_delete_confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="mini-btn secondary">{{ __('site.drafts_delete') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </main>
    <nav class="mini-nav" aria-label="{{ __('site.pwa_nav_label') }}">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tabUrl($key) }}" @if($screen === $key) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $tab['path'] }}"/></svg>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>
</body>
</html>
