@php
    $general = rescue(fn () => \App\Models\Setting::general(), fn () => [
        'site_name' => config('app.name', 'FNF Education'),
        'site_tagline' => '',
        'title_separator' => '|',
        'meta_description' => '',
        'meta_keywords' => '',
        'google_analytics_id' => '',
        'favicon' => null,
        'favicon_url' => Storage::disk('public')->url('site/favicon.png'),
        'og_image_url' => Storage::disk('public')->url('site/campus.jpg'),
    ], report: false);
    $usesDefaultFavicon = empty($general['favicon']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#e01b2c">
        <meta name="application-name" content="{{ $general['site_name'] }}">
        <meta name="title-separator" content="{{ $general['title_separator'] }}">

        <link rel="icon" href="{{ $general['favicon_url'] }}">
        @if ($usesDefaultFavicon)
            <link rel="alternate icon" href="{{ Storage::disk('public')->url('site/favicon.ico') }}">
            <link rel="apple-touch-icon" href="{{ Storage::disk('public')->url('site/apple-touch-icon.png') }}">
        @else
            <link rel="apple-touch-icon" href="{{ $general['favicon_url'] }}">
        @endif

        <title>{{ $general['site_name'] }}{{ $general['site_tagline'] ? ' '.$general['title_separator'].' '.$general['site_tagline'] : '' }}</title>
        @if ($general['meta_description'])
            <meta data-inertia="description" name="description" content="{{ $general['meta_description'] }}">
        @endif
        @if ($general['meta_keywords'])
            <meta name="keywords" content="{{ $general['meta_keywords'] }}">
        @endif

        {{-- Link previews (Facebook, WhatsApp, LinkedIn, X) --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $general['site_name'] }}">
        <meta data-inertia="og:title" property="og:title" content="{{ $general['site_name'] }}">
        @if ($general['meta_description'])
            <meta data-inertia="og:description" property="og:description" content="{{ $general['meta_description'] }}">
        @endif
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ $general['og_image_url'] }}">
        <meta name="twitter:card" content="summary_large_image">

        {{-- Not on the reset page: its URL holds the secret reset token. --}}
        @if ($general['google_analytics_id'] && app()->isProduction() && ! request()->routeIs('password.reset'))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $general['google_analytics_id'] }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', @json($general['google_analytics_id']));
            </script>
        @endif

        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
