@props([
    'title',
    'description',
])

@php
    $newsCategoryId = $latestNewsCategoryId ?? null;
    $newsCategoryLink = static function (int $teamId) use ($newsCategoryId) {
        return $newsCategoryId
            ? route('jenny.news.category.team.index', ['categoryId' => $newsCategoryId, 'teamId' => $teamId])
            : '#';
    };
@endphp

        <!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="utf-8" />
    <title>{{ $title }}</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="description" content="{{ $description }}" />

    <!-- Social media share -->
    <meta property="og:title" content="{{ $title }}" />
    <meta property="og:site_name" content="{{ $companyName }}" />
    <meta property="og:url" content="{{ route('home') }}" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:image" content="{{ asset('jenny-lei/img/info1.webp') }}" />

    <meta
            name="google-site-verification"
            content="IyXTavylJPe5Wzvx6a4FMLZ8qZLaQn3NxIV_mbAl-jQ"
    />

    @isset($ldjson)
        {!! $ldjson->toScript() !!}
    @endisset

    <!-- Favicon -->
    <link rel="icon" secure_asset="{{ asset('jenny-lei/img/favicon.ico') }}" />

    <!-- Icon Font Stylesheet -->
    <link
            href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}"
            rel="stylesheet"
            media="print"
            onload="this.media='all'"
    />

    <!-- Libraries Stylesheet -->
    <link href="{{ asset('vendor/owl-carousel/owl.carousel.min.css') }}" rel="stylesheet" />

    <!-- Customized Bootstrap Stylesheet -->
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet" />

    @googlefonts

    <!-- Template Stylesheet -->
    @vite('resources/jenny-lei/style.css')
    @stack('styles')
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-22B5421308"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }

        gtag('js', new Date());
        gtag('config', 'G-22B5421308');
    </script>
</head>

<body>
<!-- JavaScript Libraries -->
<script src="{{ asset('vendor/jquery/jquery-3.4.1.min.js') }}" defer></script>
<script src="{{ asset('vendor/jquery/jquery.lazyload.min.js') }}" defer></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ asset('vendor/owl-carousel/owl.carousel.min.js') }}" defer></script>
<!-- Topbar Start -->
<div class="container-fluid border-bottom d-none d-lg-block py-2">
    <div class="container">
        <div class="row">
            <div class="col-md-6 text-lg-start mb-lg-0 mb-2 text-center">
                <div class="d-inline-flex align-items-center">
                    <a class="text-decoration-none text-body pe-3" href="tel:0225181268">
                        <i class="bi bi-telephone me-2"></i>
                        02-2518-1268
                    </a>
                    <span class="text-body">|</span>
                    <a
                            class="text-decoration-none text-body px-3"
                            href="mailto:leiwengchi@gmail.com"
                    >
                        <i class="bi bi-envelope me-2"></i>
                        leiwengchi@gmail.com
                    </a>
                </div>
            </div>
            <div class="col-md-6 text-lg-end text-center">
                <div class="d-inline-flex align-items-center">
                    <a
                            class="text-body px-2"
                            href="https://www.facebook.com/Dr.JennyLei"
                            target="_blank"
                    >
                        <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 320 512"
                                aria-hidden="true"
                                focusable="false"
                                class="d-inline-block"
                                style="width: 1em; height: 1em; vertical-align: -0.125em;"
                                fill="currentColor"
                        >
                            <path
                                    d="M80 299.3V512H196V299.3h86.5l18-97.8H196V166.9c0-51.7 20.3-71.5 72.7-71.5c16.3 0 29.4 .4 37 1.2V7.9C291.4 4 256.4 0 236.2 0C129.3 0 80 50.5 80 159.4v42.1H14v97.8H80z"
                            />
                        </svg>
                    </a>
                    <a class="text-body px-2" href="#">
                        <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 512 512"
                                aria-hidden="true"
                                focusable="false"
                                class="d-inline-block"
                                style="width: 1em; height: 1em; vertical-align: -0.125em;"
                                fill="currentColor"
                        >
                            <path
                                    d="M311 196.8v81.3c0 2.1-1.6 3.7-3.7 3.7h-13c-1.3 0-2.4-.7-3-1.5l-37.3-50.3v48.2c0 2.1-1.6 3.7-3.7 3.7h-13c-2.1 0-3.7-1.6-3.7-3.7V196.9c0-2.1 1.6-3.7 3.7-3.7h12.9c1.1 0 2.4 .6 3 1.6l37.3 50.3V196.9c0-2.1 1.6-3.7 3.7-3.7h13c2.1-.1 3.8 1.6 3.8 3.5zm-93.7-3.7h-13c-2.1 0-3.7 1.6-3.7 3.7v81.3c0 2.1 1.6 3.7 3.7 3.7h13c2.1 0 3.7-1.6 3.7-3.7V196.8c0-1.9-1.6-3.7-3.7-3.7zm-31.4 68.1H150.3V196.8c0-2.1-1.6-3.7-3.7-3.7h-13c-2.1 0-3.7 1.6-3.7 3.7v81.3c0 1 .3 1.8 1 2.5c.7 .6 1.5 1 2.5 1h52.2c2.1 0 3.7-1.6 3.7-3.7v-13c0-1.9-1.6-3.7-3.5-3.7zm193.7-68.1H327.3c-1.9 0-3.7 1.6-3.7 3.7v81.3c0 1.9 1.6 3.7 3.7 3.7h52.2c2.1 0 3.7-1.6 3.7-3.7V265c0-2.1-1.6-3.7-3.7-3.7H344V247.7h35.5c2.1 0 3.7-1.6 3.7-3.7V230.9c0-2.1-1.6-3.7-3.7-3.7H344V213.5h35.5c2.1 0 3.7-1.6 3.7-3.7v-13c-.1-1.9-1.7-3.7-3.7-3.7zM512 93.4V419.4c-.1 51.2-42.1 92.7-93.4 92.6H92.6C41.4 511.9-.1 469.8 0 418.6V92.6C.1 41.4 42.2-.1 93.4 0H419.4c51.2 .1 92.7 42.1 92.6 93.4zM441.6 233.5c0-83.4-83.7-151.3-186.4-151.3s-186.4 67.9-186.4 151.3c0 74.7 66.3 137.4 155.9 149.3c21.8 4.7 19.3 12.7 14.4 42.1c-.8 4.7-3.8 18.4 16.1 10.1s107.3-63.2 146.5-108.2c27-29.7 39.9-59.8 39.9-93.1z"
                            />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Topbar End -->

<!-- Navbar Start -->
<div class="container-fluid sticky-top bg-white shadow-sm">
    <div class="container">
        <nav class="navbar navbar-expand-lg navbar-light py-lg-0 bg-white py-3">
            <a href="{{ route('home') }}" class="navbar-brand">
                <div class="row">
                    <div class="col">
                        <img
                                src="{{ asset('jenny-lei/img/logo_min.png') }}"
                                alt="logo"
                                width="45px"
                                height="45px"
                        />
                    </div>
                    <div class="col">
                        <div id="title" class="text-uppercase m-0 text-custom">
                            {{ $companyName }}
                        </div>
                    </div>
                </div>
            </a>
            <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#navbarCollapse"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="navbar-collapse collapse" id="navbarCollapse">
                <div class="navbar-nav ms-auto py-0">
                    <a href="{{ route('home') }}" class="nav-item nav-link">首頁</a>
                    <a href="#about" class="nav-item nav-link">關於我們</a>
                    <a href="{{ route('jenny.team.index') }}" class="nav-item nav-link">
                        團隊成員
                    </a>
                    {{-- <a href="{{ route('news.index', ['company' => $company]) }}" class="nav-item nav-link">最新消息</a> --}}
                    <div class="nav-item dropdown">
                        <a
                                href="#"
                                class="nav-link dropdown-toggle"
                                data-bs-toggle="dropdown"
                        >
                            最新消息
                        </a>
                        <div class="dropdown-menu m-0">
                            <a
                                    href="{{ $newsCategoryLink(1) }}"
                                    class="dropdown-item"
                            >
                                慢病體重管理
                            </a>
                            <a
                                    href="{{ $newsCategoryLink(2) }}"
                                    class="dropdown-item"
                            >
                                身心科
                            </a>
                        </div>
                    </div>
                    <a href="{{ route('home') }}#contactus" class="nav-item nav-link">
                        聯絡我們
                    </a>
                </div>
            </div>
        </nav>
    </div>
</div>
<!-- Navbar End -->

{{ $slot }}

<!-- Footer Start -->
<div class="container-fluid bg-dark border-top border-secondary py-4 text-light">
    <div class="container">
        <div class="row g-5">
            <div class="col-md-6 text-md-start text-center">
                <p class="mb-md-0">
                    &copy;
                    <a class="text-custom" href="{{ route('home') }}">
                        {{ $companyName }}
                    </a>
                    . All Rights Reserved.
                </p>
            </div>
            <div class="col-md-6 text-md-end text-center">
                <p class="mb-0">
                    Designed by
                    <a class="text-custom" href="{{ config('project.aitehub_url') }}">
                        {{ $aitehubName }}
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
<!-- Footer End -->

<!-- Back to Top -->
<a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top">
    <i class="bi bi-arrow-up"></i>
</a>

<!-- Template Javascript -->
{{-- <script src="{{ assets('jenny-lei/main.js') }}" defer></script> --}}
@vite('resources/jenny-lei/main.js')
</body>
</html>
