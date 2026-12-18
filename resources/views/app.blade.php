<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    @php($seo = $page['props']['seo'] ?? null)
    {{-- With SSR running, @inertiaHead already renders the page <title>. --}}
    @unless (app(\Inertia\Ssr\SsrState::class)->setPage($page)->dispatch())
        <title inertia>{{ $seo['full_title'] ?? config('app.name', 'Laravel') }}</title>
    @endunless
    @if ($seo)
        <meta name="description" content="{{ $seo['description'] }}">
        <meta name="robots" content="{{ $seo['robots'] }}">
        @if ($seo['canonical'])
            <link rel="canonical" href="{{ $seo['canonical'] }}">
            <meta property="og:url" content="{{ $seo['canonical'] }}">
        @endif
        <meta property="og:site_name" content="{{ \App\Support\Seo\Seo::BRAND }}">
        <meta property="og:locale" content="ro_RO">
        <meta property="og:type" content="{{ $seo['type'] }}">
        <meta property="og:title" content="{{ $seo['full_title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $seo['full_title'] }}">
        <meta name="twitter:description" content="{{ $seo['description'] }}">
        {{-- Pages without a photo of their own still get a share image. --}}
        <meta property="og:image" content="{{ $seo['image'] ?: url('/icons/og-default.png') }}">
        <meta property="og:image:alt" content="{{ $seo['title'] }}">
        @unless ($seo['image'])
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
        @endunless
        <meta name="twitter:image" content="{{ $seo['image'] ?: url('/icons/og-default.png') }}">
        @foreach ($seo['json_ld'] as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Non-blocking: the stylesheet loads async (display=swap), with a plain fallback for no-JS. --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300..800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300..800&display=swap"></noscript>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/assets/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" href="/icons/icon-192.png" sizes="192x192">

    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="EventsHub">
    <meta name="format-detection" content="telephone=no">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <!-- Main Styling -->
    <link href="/assets/css/argon-dashboard-tailwind.css?v=1.0.1" rel="stylesheet" />
    <!-- Scripts -->
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased">
{{--<script src="/assets/js/sidenav-burger.js" async></script>--}}
{{--<script src="/assets/js/plugins/perfect-scrollbar.min.js" async></script>--}}
{{--<script src="/assets/js/argon-dashboard-tailwind.js?v=1.0.1" async></script>--}}
@inertia
</body>
</html>
