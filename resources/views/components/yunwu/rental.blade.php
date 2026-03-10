<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <link href="{{ asset('vendor/owl-carousel/owl.carousel.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/owl-carousel/owl.theme.default.min.css') }}" rel="stylesheet">
    <!-- JavaScript Libraries -->
    <script src="{{ asset('vendor/owl-carousel/owl.carousel.min.js') }}" defer></script>

    <section class="md:py-24 bg-cover bg-center" id="intro" style="background-image: url('/yunwu/img/bg_intro.webp');">
        <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
            場地租借</h2>
        <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-4 lg:gap-16 xl:gap-24 lg:py-24 lg:px-6">
            <div class="col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="owl-carousel owl-theme">
                        @for($i=1; $i<7; $i++)
                            <div class="">
                                <img class="owl-lazy"
                                     data-src="{{ route('home') .'/yunwu/img/rental-' . $i . '.webp'}}">
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
            <div class=" col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="text-gray-500 sm:text-lg">
                        <p class="mb-8 font-light text-white lg:text-xl">
                            總坪數30坪，包含內場及外場。<br>
                            內場含多功能交誼空間、無線網路連接與空調；<br>
                            外場含茶水間、微波爐、冰箱、飲水機及洗手間。<br>
                            提供無線投影機、投影布幕、全牆面大白板、無線麥克風2支及優質的擴音設備。<br>
                            場地適用於研討會、工作坊、座談或其他活動用途。
                        </p>
                        <p class="mb-8 font-light text-white lg:text-xl">
                            <a href="tel:0223621574">電話：02-23621574</a><br>
                            <a href="mailto:service@yunwu.org.tw">服務信箱：service@yunwu.org.tw</a>
                        </p>
                    </div>
                    <div class="">
                        <a target="_blank"
                           href="https://yunwufoundation-my.sharepoint.com/:w:/g/personal/share_yunwu_yunwu_org_tw/ESCKLa6wMTtJh9bUGbqFD44BjeRvQsjvAHBc_Yh8xkAlfA?e=xqQn2x"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200
                            font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">租借辦法</a>
                        <a target="_blank"
                           href="https://yunwufoundation-my.sharepoint.com/:w:/g/personal/share_yunwu_yunwu_org_tw/EWNrZ03pA8VKqXmvnIw05-IBn6B2ad5zIZOv-8yvlH-qZg?e=CBR4jt"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 mx-3
                            font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">租借申請單
                        </a>
                        <a target="_blank"
                           href="https://yunwufoundation-my.sharepoint.com/:w:/g/personal/share_yunwu_yunwu_org_tw/EXjknSudQPNFlV18wGq9neEBMAFkYqdDOKHa9MQ1pdTe9A?e=QGsQFr"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200
                            font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">終止租借申請單
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-yunwu.index>