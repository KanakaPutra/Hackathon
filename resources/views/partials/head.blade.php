<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

@php($faviconVersion = is_file(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : 1)
<link rel="icon" type="image/png" sizes="64x64" href="/favicon.png?v={{ $faviconVersion }}">
<link rel="icon" href="/favicon.ico?v={{ $faviconVersion }}" sizes="any">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v={{ $faviconVersion }}">
@include('partials.pwa')

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@php($navbarScriptVersion = is_file(public_path('js/navbar.js')) ? filemtime(public_path('js/navbar.js')) : 1)
<script src="/js/navbar.js?v={{ $navbarScriptVersion }}" defer></script>
@php($windScriptVersion = is_file(public_path('js/wind-status.js')) ? filemtime(public_path('js/wind-status.js')) : 1)
<script src="/js/wind-status.js?v={{ $windScriptVersion }}" defer></script>
@php($mapScriptVersion = is_file(public_path('js/disaster-map.js')) ? filemtime(public_path('js/disaster-map.js')) : 1)
<script src="/js/disaster-map.js?v={{ $mapScriptVersion }}" defer></script>
@php($mitigationScriptVersion = is_file(public_path('js/mitigation-hub.js')) ? filemtime(public_path('js/mitigation-hub.js')) : 1)
<script src="/js/mitigation-hub.js?v={{ $mitigationScriptVersion }}" defer></script>
@php($chatCoreScriptVersion = is_file(public_path('js/kaldera-chat-core.js')) ? filemtime(public_path('js/kaldera-chat-core.js')) : 1)
<script src="/js/kaldera-chat-core.js?v={{ $chatCoreScriptVersion }}" defer></script>
@php($chatbotScriptVersion = is_file(public_path('js/kaldera-chatbot.js')) ? filemtime(public_path('js/kaldera-chatbot.js')) : 1)
<script src="/js/kaldera-chatbot.js?v={{ $chatbotScriptVersion }}" defer></script>
@php($gunungDetailScriptVersion = is_file(public_path('js/gunung-api-detail.js')) ? filemtime(public_path('js/gunung-api-detail.js')) : 1)
<script src="/js/gunung-api-detail.js?v={{ $gunungDetailScriptVersion }}" defer></script>
@php($tourScriptVersion = is_file(public_path('js/dashboard-tour.js')) ? filemtime(public_path('js/dashboard-tour.js')) : 1)
<script src="/js/dashboard-tour.js?v={{ $tourScriptVersion }}" defer></script>
@fluxAppearance
<script>
    try {
        window.localStorage.setItem('flux.appearance', 'dark');
    } catch {}
    document.documentElement.classList.add('dark');
    document.documentElement.classList.remove('light');
</script>
