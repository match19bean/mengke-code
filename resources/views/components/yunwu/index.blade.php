@props([
'title',
'description',
])

        <!DOCTYPE html>
<html lang="zh-TW">
<head>
    <title>{{ $title }}</title>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="description" content="{{ $description }}" />

    <!-- Social media share -->
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:site_name" content="{{ $companyName }}">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ secure_asset('yunwu/img/bg_main.webp') }}">

    @isset($ldjson)
        {!! $ldjson->toScript() !!}
    @endisset

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('yunwu/img/favicon_foundation-32x32.png') }}">
    <link href="{{ asset('vendor/owl-carousel/owl.carousel.min.css') }}" rel="stylesheet" media="print"
          onload="this.media='all'">
    <link href="{{ asset('vendor/owl-carousel/owl.theme.default.min.css') }}" rel="stylesheet" media="print"
          onload="this.media='all'">
    @googlefonts

    @vite(['resources/css/app.css', 'resources/yunwu/style.css'])
    @stack('styles')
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
<body>
<!-- JavaScript Libraries -->
<script src="{{ asset('vendor/jquery/jquery-3.4.1.min.js') }}" defer></script>
<script src="{{ asset('vendor/jquery/jquery.lazyload.min.js') }}" defer></script>
<script src="{{ asset('vendor/owl-carousel/owl.carousel.min.js') }}" defer></script>
@vite(['resources/js/app.js', 'resources/yunwu/main.js'])
<header class="fixed w-full z-10">
    <nav class="border-gray-200 py-2.5 bg-green-800">
        <div class="flex flex-wrap items-center justify-between max-w-(--breakpoint-xl) px-4 mx-auto">
            <a href="{{ route('home', ['company' => $company]) }}" class="flex items-center">
                <img src="{{ asset('yunwu/img/logo.svg') }}" class="h-6 mr-3 sm:h-9" alt="王雲五基金會 Logo" />
                {{--                <span class="self-center text-xl font-semibold whitespace-nowrap">Landwind</span>--}}
            </a>
            <div class="flex items-center lg:order-2">
                <button data-collapse-toggle="mobile-menu-2" type="button"
                        class="inline-flex items-center p-2 ml-1 text-sm text-white rounded-lg lg:hidden focus:outline-none focus:ring-2 focus:ring-gray-200"
                        aria-controls="mobile-menu-2" aria-expanded="false">
                    <span class="sr-only">開啟目錄</span>
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                              d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                              clip-rule="evenodd"></path>
                    </svg>
                    <svg class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20"
                         xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                              d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                              clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
            <div class="items-center justify-between hidden w-full lg:flex lg:w-auto lg:order-1" id="mobile-menu-2">
                <ul class="flex flex-col mt-4 font-medium lg:flex-row lg:space-x-8 lg:mt-0">
                    <li>
                        <a href="{{ route('home') . '/' }}#missions"
                           class="menu-lev-1"
                           aria-current="page">基金會使命</a>
                    </li>
                    <li>
                        <a href="{{ route('home') . '/' }}#intro"
                           class="menu-lev-1">雲五先生介紹</a>
                    </li>
                    <li>
                        <a href="{{ route('home') . '/' }}#events"
                           class="menu-lev-1">活動資訊</a>
                    </li>
                    <li>
                        <a href="{{ route('home') . '/' }}#collections"
                           class="menu-lev-1">雲五館藏</a>
                    </li>
                    <li>
                        <a href="{{ route('home') . '/' }}#volunteers"
                           class="menu-lev-1">志工參與</a>
                    </li>
                    <li>
                        <a href="{{ route('home') . '/' }}#donations"
                           class="menu-lev-1">支持我們</a>
                    </li>
                </ul>
            </div>

        </div>
    </nav>
</header>

{{ $slot }}

<footer class="bg-gray-500">
    <div class="max-w-(--breakpoint-xl) p-4 py-6 mx-auto md:p-8 lg:p-10">
        <div class="-mx-4 flex flex-wrap">
            <div class="w-full px-4 md:w-1/2">
                <div class="mb-10 w-full text-lg font-semibold text-white mb-9">
                    <p>
                        地址：台北市大安區新生南路三段19巷8號
                    </p>
                    <p>
                        <a class="hover:text-gray-900"
                           href="mailto:service@yunwu.org.tw">服務信箱：service@yunwu.org.tw</a>
                    </p>
                    <p>
                        <a class="hover:text-gray-900" href="tel:0223621574">電話：(02)2362-1574</a>
                    </p>
                    </p>
                    <div class="flex items-center mt-2">
                        <button class="shadow-lg font-normal h-10 w-10 items-center justify-center bg-[#1877F2]
                     align-center rounded-full outline-none focus:outline-none mr-2 p-1" type="button">
                            <a target="_blank" href="https://www.facebook.com/yunwufoundation/">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="h-8 w-8"
                                >
                                    <circle cx="12" cy="12" r="10.25" fill="#1877F2" />
                                    <g transform="translate(12 12) scale(1.18) translate(-12 -12)">
                                        <path
                                                fill="#ffffff"
                                                d="M13.5 20v-7h2.3l.3-2.7h-2.6V8.6c0-.8.2-1.3 1.3-1.3h1.4V4.9c-.2 0-1-.1-2-.1c-2 0-3.3 1.2-3.3 3.4v1.9H8.7V13H11v7h2.5z"
                                        />
                                    </g>
                                </svg>
                            </a>
                        </button>
                    </div>
                </div>
            </div>
            <div class="w-full px-4 md:w-1/2">
                <div class="mb-10 w-full">
                    <h4 class="mb-9 text-lg font-semibold text-white">友站連結</h4>
                    <ul>
                        <li>
                            <a class="text-white hover:text-gray-900 font-semibold block pb-2 text-base"
                               href="https://www.cptw.com.tw"
                            >臺灣商務印書館</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="text-center">
            <span class="block text-base text-center text-white">&copy;
                <a href="#">{{ $companyName }}</a>
                . All Rights Reserved. Designed by
                <a href="{{ config('project.aitehub_url') }}">{{ $aitehubName }}</a>
                </span>
    </div>
</footer>

<a href="#"
   class="back-top fixed p-4 rounded bg-gray-100 border border-gray-100 text-gray-500  right-4 bottom-4 block opacity-90"
   aria-label="Scroll To Top">
    <svg width="1rem" height="1rem" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
        <path fill-rule="evenodd" d="M8 3.5a.5.5 0 01.5.5v9a.5.5 0 01-1 0V4a.5.5 0 01.5-.5z" clip-rule="evenodd"></path>
        <path fill-rule="evenodd"
              d="M7.646 2.646a.5.5 0 01.708 0l3 3a.5.5 0 01-.708.708L8 3.707 5.354 6.354a.5.5 0 11-.708-.708l3-3z"
              clip-rule="evenodd"></path>
    </svg>
</a>
</body>
</html>
