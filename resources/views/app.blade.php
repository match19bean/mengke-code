<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="refresh" content="”{{ config('session.lifetime') * 60 }}”" />
    {{--    <meta name="csp-nonce" content="@cspNonce()">--}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Social media share -->
    <meta property="og:title" content="{{ $title ?? '' }}" />
    <meta property="og:site_name" content="{{ $companyName ?? '' }}" />
    <meta property="og:url" content="{{ route('home') }}" />
    <meta property="og:description" content="{{ $description ?? '' }}" />
    <meta property="og:image" content="{{ asset('assets/img/background.webp') }}" />
    @if (isset($ldjson))
        {!! $ldjson->toScript() !!}
    @endif

    <title inertia>{{ config('app.name', 'Laravel') }}</title>

    <link rel="icon" type="image/png" href="{{ secure_asset('platform/favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ secure_asset('platform/favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ secure_asset('platform/favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ secure_asset('platform/favicon/apple-touch-icon.png') }}" />
    <link rel="manifest" href="{{ secure_asset('platform/favicon/site.webmanifest') }}" />



    {{--課程頁圖示使用--}}
    <link
            href="{{ asset('aitehub/remixicon/remixicon.css') }}"
            rel="stylesheet"
            media="print"
            onload="this.media='all'"
    />
    @routes
    @vite(['resources/js/vue.js', 'resources/js/app.js', 'resources/platform/app.css'])
    @inertiaHead
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-3LLTP9YELF"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }

        gtag('js', new Date());

        gtag('config', 'G-3LLTP9YELF');
    </script>
</head>
<body class="font-sans antialiased">
@inertia
<x-impersonate::banner />
</body>
</html>
