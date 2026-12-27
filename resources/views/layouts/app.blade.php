<!DOCTYPE html>
<html lang="zh-Hant" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#111827">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Roy 筆記">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Roy 筆記">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ url('/favicon.ico') }}?v=20261015" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ url('/images/icons/favicon-32x32.png') }}?v=20261015">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ url('/images/icons/favicon-16x16.png') }}?v=20261015">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ url('/images/icons/blog-icon-192x192.png') }}?v=20261015">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ url('/images/icons/blog-icon-512x512.png') }}?v=20261015">
    <link rel="apple-touch-icon" href="{{ url('/images/icons/blog-icon-180x180.png') }}?v=20261015">
    <meta name="msapplication-TileColor" content="#111827">
    <meta name="msapplication-TileImage" content="{{ url('/images/icons/blog-icon-144x144.png') }}?v=20261015">
    <link href="{{ url('/images/icons/blog-splash-640x1136.png') }}?v=20261015" media="(device-width: 320px) and (device-height: 568px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-750x1334.png') }}?v=20261015" media="(device-width: 375px) and (device-height: 667px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-1125x2436.png') }}?v=20261015" media="(device-width: 375px) and (device-height: 812px) and (-webkit-device-pixel-ratio: 3)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-828x1792.png') }}?v=20261015" media="(device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-1242x2688.png') }}?v=20261015" media="(device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 3)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-1536x2048.png') }}?v=20261015" media="(device-width: 768px) and (device-height: 1024px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-1668x2224.png') }}?v=20261015" media="(device-width: 834px) and (device-height: 1112px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-1668x2388.png') }}?v=20261015" media="(device-width: 834px) and (device-height: 1194px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <link href="{{ url('/images/icons/blog-splash-2048x2732.png') }}?v=20261015" media="(device-width: 1024px) and (device-height: 1366px) and (-webkit-device-pixel-ratio: 2)" rel="apple-touch-startup-image" />
    <title>@yield('title', config('seo.site_name'))</title>
    @yield('meta')
    <link rel="alternate" type="application/rss+xml" title="{{ config('seo.site_name') }}" href="{{ route('feed.xml') }}">
    @if(config('services.google.tag') || config('services.google.analytics_id'))
        <link rel="preconnect" href="https://www.google-analytics.com">
        <link rel="preconnect" href="https://www.googletagmanager.com">
        <link rel="dns-prefetch" href="https://www.google-analytics.com">
        <link rel="dns-prefetch" href="https://www.googletagmanager.com">
    @endif
    @include('layouts.tracking_header')
    @stack('head')
    {{-- 在任何 CSS 之前先套用主題，避免深色模式使用者每次載入先閃一下淺色（FOUC）；按鈕綁定仍在 body 底部 --}}
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('theme') || 'system';
                document.documentElement.dataset.theme = saved === 'system'
                    ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                    : saved;
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --bg: #ffffff;
            --text: #0f1830;
            --muted: #55607a;
            --link: #b23c07;
            --line: #e3e7ee;
            --rule: #0f1830;
            --field: #7f899c;
            --inline-code: #f4f6f9;
            --focus: #0f1830;
            --code-bg: #2f333d;
            --code-text: #cdd3de;
            --code-border: #292c33;
        }
        [data-theme="dark"] {
            --bg: #111a2c;
            --text: #e8ecf4;
            --muted: #a7b0c2;
            --link: #fb923c;
            --line: #2b3750;
            --rule: #e8ecf4;
            --field: #71809c;
            --inline-code: #1a2540;
            --focus: #ffffff;
            --code-bg: #111827;
            --code-text: #e5e7eb;
            --code-border: #374151;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Noto Sans TC", "PingFang TC", "Segoe UI", sans-serif;
            line-height: 1.6;
            background: var(--bg);
            color: var(--text);
            {{-- 長網址、長英文字串可斷行，不撐寬整頁 --}}
            overflow-wrap: break-word;
        }
        a { color: var(--link); text-underline-offset: 3px; }
        :focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
        .wrap, .container { max-width: 840px; margin: 0 auto; padding: 0 20px; }
        .meta { color: var(--muted); font-size: 0.9375rem; }
        .top { --focus: #ffffff; background: #0b1220; color: #ffffff; }
        .top .wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; min-height: 60px; }
        .brand { display: inline-flex; align-items: center; gap: 12px; min-height: 44px; color: inherit; font-weight: 600; text-decoration: none; }
        .mark { display: inline-flex; align-items: flex-end; font: 800 1.875rem/1 Arial, Helvetica, sans-serif; letter-spacing: -0.03em; }
        .mark i { width: 0.2em; height: 0.2em; margin: 0 0 0.13em 0.08em; background: #f97316; }
        {{-- 固定最小寬度：切換外觀時文字長短不同，不推動旁邊的標題 --}}
        .theme-btn { margin-left: auto; min-width: min(7em, 100%); min-height: 40px; border: 0; padding: 0; background: none; color: #c3cad9; font: inherit; font-size: 0.875rem; text-align: right; cursor: pointer; }
        .top-home .wrap { flex-wrap: nowrap; gap: 34px; padding-block: 26px; }
        .top-home .mark { font-size: 6.5rem; }
        .intro { flex: 1; min-width: 0; }
        .intro-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; column-gap: 12px; color: #c3cad9; }
        .intro h1 { margin: 0; font-size: 1.0625rem; font-weight: 600; }
        .intro p { margin: 0; font-size: 1.3125rem; font-weight: 500; line-height: 1.65; }
        .links { display: flex; flex-wrap: wrap; column-gap: 18px; font-size: 0.875rem; }
        .links a { padding: 8px 0; color: inherit; text-underline-offset: 4px; }
        .intro .links { margin-top: 4px; color: #c3cad9; }
        {{-- 列表與「接著看」共用的一行：日期、標題、分類；手機標題在上 --}}
        .row { position: relative; display: grid; grid-template-columns: 3.9rem minmax(0, 1fr) 6rem; column-gap: 14px; align-items: baseline; border-bottom: 1px solid var(--line); padding: 12px 0; color: var(--muted); font-size: 0.8125rem; }
        .row h2, .row h3 { grid-area: 1 / 2 / span 2; margin: 0; color: var(--text); font-size: 1.0625rem; font-weight: 600; line-height: 1.5; }
        .row time { grid-area: 1 / 1; font: 0.875rem ui-monospace, Menlo, monospace; }
        .row-category, .row-replies { grid-column: 3; text-align: right; }
        .row-category { grid-row: 1; }
        .row-replies { grid-row: 2; }
        .cover { color: inherit; text-decoration: none; }
        .cover::after { content: ""; position: absolute; inset: 0; }
        .cover:hover { text-decoration: underline; }
        .cover:focus-visible { outline: 0; }
        .cover:focus-visible::after { outline: 2px solid var(--focus); outline-offset: 2px; }
        .site-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; column-gap: 18px; margin-top: 40px; border-top: 1px solid var(--line); padding: 14px 0 40px; color: var(--muted); font-size: 0.875rem; }
        {{-- AdSense 沒廣告可放時把外框縮成 0 並置中，內層仍是原寬，會往右撐出左右捲；只收掉這種空殼，有廣告的版位不受影響 --}}
        ins.adsbygoogle[data-ad-status="unfilled"][style*="width: 0px"] > div { display: none !important; }
        @media (max-width: 600px) {
            .top .wrap { min-height: 52px; }
            .top-home .wrap { align-items: flex-start; gap: 16px; padding-block: 12px 8px; }
            .top-home .mark { padding-top: 8px; font-size: 3.25rem; }
            .intro p { font-size: 1.0625rem; }
            .row { grid-template-columns: auto minmax(0, 1fr) auto; column-gap: 0; row-gap: 2px; }
            .row h2, .row h3 { grid-area: 1 / 1 / auto / -1; }
            .row time { grid-row: 2; }
            .row-category { grid-row: 2; }
            .row-replies { grid-column: 2; text-align: left; }
            .row-replies::before { content: "・"; }
        }
    </style>
    @stack('page-styles')
</head>
<body>
@include('layouts.tracking_noscript')
<header class="top @yield('top-class')">
    <div class="wrap">
        @hasSection('intro')
            @yield('intro')
        @else
            <a class="brand" href="{{ route('home') }}"><span class="mark" aria-hidden="true">R<i></i></span>{{ config('seo.site_name') }}</a>
            @include('layouts.theme_button')
        @endif
    </div>
</header>
{{-- AdSense 自動廣告用 div.container > main.panel > article.article-content 這個路徑找文章內的版位，改名會讓文章廣告消失 --}}
<div class="container">
    <main class="panel">
        @yield('content')
    </main>

    <footer class="site-footer">
        @include('layouts.profile_links')
        <small>Copyright &copy; {{ now()->year }} Roy</small>
    </footer>
</div>
<script>
    (() => {
        const root = document.documentElement;
        const saved = localStorage.getItem('theme') || 'system';
        const apply = (mode) => {
            if (mode === 'system') {
                root.dataset.theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                return;
            }
            root.dataset.theme = mode;
        };
        const label = (mode) => '外觀：' + (mode === 'light' ? '淺色' : mode === 'dark' ? '深色' : '跟隨系統');
        apply(saved);
        const btn = document.getElementById('themeToggle');
        btn?.addEventListener('click', () => {
            const current = localStorage.getItem('theme') || 'system';
            const next = current === 'light' ? 'dark' : current === 'dark' ? 'system' : 'light';
            localStorage.setItem('theme', next);
            apply(next);
            btn.textContent = label(next);
        });
        if (btn) {
            btn.textContent = label(saved);
        }
    })();
</script>
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }
</script>
@stack('scripts')
</body>
</html>
