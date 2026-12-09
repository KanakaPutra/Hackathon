@if (config('pwa.enabled', true))
    <link rel="manifest" href="/manifest.webmanifest" />
    <meta name="theme-color" content="{{ config('pwa.theme_color', '#0a0a0a') }}" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <meta name="apple-mobile-web-app-title" content="{{ config('pwa.short_name', config('app.name', 'Laravel')) }}" />
    @php($pwaScriptVersion = is_file(public_path('js/pwa.js')) ? filemtime(public_path('js/pwa.js')) : 1)
    <script src="/js/pwa.js?v={{ $pwaScriptVersion }}" defer></script>
@endif
