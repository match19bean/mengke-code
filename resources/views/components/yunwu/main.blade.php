<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>
    <!-- main block -->
    <section class="md:py-72 bg-no-repeat bg-cover bg-center" id="main"
             style="background-image: url('/yunwu/img/bg_main.webp');">
        <div class="grid max-w-(--breakpoint-xl) px-4 pt-20 pb-8 mx-auto lg:gap-8 xl:gap-0 lg:py-16 lg:grid-cols-12 lg:pt-28">
            <div class="mr-auto place-self-center lg:col-span-7">
                <h1 class="max-w-2xl mb-4 text-4xl font-extrabold leading-none tracking-tight md:text-5xl xl:text-6xl text-white">
                    王雲五基金會</h1>
                <p>
                <h2 class="max-w-2xl mb-6 font-bold text-white lg:mb-8 md:text-lg lg:text-3xl">普及教育 文化推廣</h2>
                <div class="space-y-4 sm:flex sm:space-y-0 sm:space-x-4">
                    <a href="{{ route('yunwu.news.category.index', ['categoryId' => array_search('活動講座', $newsCategories)]) }}"
                       class="flex lg:inline-flex items-center justify-center w-full px-5 py-3 text-xl font-semibold
                        text-center text-blueGray-800 lg:text-white bg-gray-300 lg:bg-transparent border border-gray-200
                         rounded-lg sm:w-auto hover:bg-yellow-400 focus:ring-4 focus:ring-gray-100">
                        活動講座
                    </a>
                    <a href="{{ route('yunwu.about-us') }}"
                       class="flex lg:inline-flex items-center justify-center w-full px-5 py-3 text-xl font-semibold
                        text-center text-blueGray-800 lg:text-white bg-gray-300 lg:bg-transparent border border-gray-200
                         rounded-lg sm:w-auto hover:bg-yellow-400 focus:ring-4 focus:ring-gray-100">
                        關於我們
                    </a>
                </div>
            </div>
        </div>
    </section>
    <!-- main block -->

    <!-- Start missions -->
    <section class="bg-emerald-600 md:py-24" id="missions">
        <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
            基金會使命</h2>
        <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-4 lg:gap-16 xl:gap-24 lg:py-24 lg:px-6">
            <div class="col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="">
                        <img class="w-1/4 mx-auto lazy" data-original="{{ asset('yunwu/img/book.svg') }}"
                             alt="普及教育">
                    </div>
                    <div class="text-gray-500 sm:text-lg">
                        <h2 class="mb-4 text-3xl font-extrabold tracking-tight text-white text-center">普及教育</h2>
                        <p class="mb-8 font-light text-white lg:text-xl">
                            改善生活需從教育著手，我們扎根文化教育，協助偏遠地區學校及非山非市學校獲取充足的閱讀資源，增加學習弱勢學生的文化刺激，豐富知識來源。</p>
                    </div>
                    <div class="flex">
                        <a href="{{ route('yunwu.about-us') . '#mission1' }}"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200
                            font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                    </div>
                </div>
            </div>
            <div class="col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="">
                        <img class="w-1/4 mx-auto lazy" data-original="{{ asset('yunwu/img/brush.svg') }}"
                             alt="教育普及">
                    </div>
                    <div class="text-gray-500 sm:text-lg">
                        <h2 class="mb-4 text-3xl font-extrabold tracking-tight text-white text-center">文化推廣</h2>
                        <p class="mb-8 font-light text-white lg:text-xl">
                            發揚王雲五先生的自學精神，舉辦自學力論壇，並推廣閱讀、書寫等多元文化活動，廣邀有興趣的朋友與學子參與，達成普及自學力培養與文化推廣的理念。</p>
                    </div>
                    <div class="flex">
                        <a href="{{ route('yunwu.about-us') . '#mission2' }}"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200
                           font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End missions -->

    <!-- Start intro -->
    <section class="md:py-24 bg-cover bg-center" id="intro" style="background-image: url('/yunwu/img/bg_intro.webp');">
        <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
            王雲五先生介紹</h2>
        <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-4 lg:gap-16 xl:gap-24 lg:py-24 lg:px-6">
            <div class="col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="">
                        <img class="w-full mx-auto lazy" data-original="{{ asset('yunwu/img/intro.webp') }}"
                             alt="王雲五先生">
                    </div>
                </div>
            </div>
            <div class="col-span-2 mb-8">
                <div class="text-gray-500 sm:text-lg">
                    <div class="text-gray-500 sm:text-lg">
                        <p class="mb-8 font-light text-white lg:text-xl">
                            王雲五先生本名日祥，字雲五，後來則以字行世，原籍廣東省香山縣（今中山縣），清光緒十四年（1888）在上海出生。雲五先生早年由於家庭因素無法就讀正規學校，只能走自學一途，卻因此培養出對知識和閱讀的興趣，成年後更在出版界創造出輝煌成績。民國四十年，雲五先生由香港來臺灣定居，擔當諸多重要的公職，退休後又接任臺灣商務印書館董事長。即使到了晚年，雲五先生對教育和文化事業仍然十分掛心，因此獨資興建了「王雲五圖書館」，將兩萬多冊私人藏書都移交該館，開放給大眾閱讀，並且成立「王雲五基金會」，發放獎學金，推廣自學風氣。民國六十八年，雲五先生辭世，享耆壽九十二歲。出生在新舊時代交替變革之際的雲五先生，沒有機會接受現代教育、獲得學位和文憑，但他憑藉著畢生不懈努力，終成為自學成才的一代典範。</p>
                    </div>
                    <div class="flex">
                        <a href="{{ route('yunwu.intro') }}"
                           class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End intro -->

    <!-- Start events -->
    <section class="md:py-24 bg-white" id="events">
        <div class="max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:py-24 lg:px-6">
            <div class="max-w-(--breakpoint-md) mx-auto mb-8 text-center lg:mb-12">
                <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-black lg:mb-8 lg:text-5xl">
                    活動資訊</h2>
            </div>
            <div class="space-y-8 lg:grid lg:grid-cols-3 sm:gap-6 xl:gap-10 lg:space-y-0">
                <div class="flex flex-col max-w-lg p-6 mx-auto text-center text-gray-900 bg-neutral-400 border border-gray-100 rounded-lg shadow xl:p-8">
                    <h3 class="mb-4 text-3xl font-semibold">活動講座</h3>
                    <p class="font-light text-gray-500 sm:text-lg"></p>
                    <div class="flex items-baseline justify-center my-8">
                        <img class="w-full mx-auto lazy h-52" data-original="{{ asset('yunwu/img/events-main.webp') }}"
                             alt="活動講座">
                    </div>
                    <a href="{{ route('yunwu.news.category.index', ['categoryId' => array_search('活動講座', $newsCategories)]) }}"
                       class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium
                        rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                </div>
                <div class="flex flex-col max-w-lg p-6 mx-auto text-center text-gray-900 bg-neutral-400 border border-gray-100 rounded-lg shadow xl:p-8">
                    <h3 class="mb-4 text-3xl font-semibold">自學獎學金</h3>
                    <p class="font-light text-gray-500 sm:text-lg"></p>
                    <div class="flex items-baseline justify-center my-8">
                        <img class="w-full mx-auto lazy h-52"
                             data-original="{{ asset('yunwu/img/scholarship-main.webp') }}"
                             alt="王雲五先生自學獎學金">
                    </div>
                    <a href="{{ route('yunwu.news.category.index', ['categoryId' => array_search('自學獎學金', $newsCategories)]) }}"
                       class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium
                        rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                </div>
                <div class="flex flex-col max-w-lg p-6 mx-auto text-center text-gray-900 bg-neutral-400 border border-gray-100 rounded-lg shadow xl:p-8">
                    <h3 class="mb-4 text-3xl font-semibold">場地租借</h3>
                    <p class="font-light text-gray-500 sm:text-lg"></p>
                    <div class="flex items-baseline justify-center my-8">
                        <img class="w-full mx-auto lazy h-52" data-original="{{ asset('yunwu/img/rental-main.webp') }}"
                             alt="場地租借">
                    </div>
                    <a href="{{ route('yunwu.rental') }}"
                       class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium
                        rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                </div>
            </div>
        </div>
    </section>
    <!-- End events -->

    <!-- Start collections -->
    <section class="md:py-24 bg-neutral-600" id="collections">
        <div class="max-w-(--breakpoint-xl) px-4 pb-8 mx-auto lg:pb-24 lg:px-6 ">
            <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
                雲五館藏</h2>
            <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-4 lg:gap-16 xl:gap-24 lg:py-24 lg:px-6">
                <div class="col-span-2 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="">
                            <img class="w-full mx-auto lazy" data-original="{{ asset('yunwu/img/collections.webp') }}"
                                 alt="雲五館藏">
                        </div>
                    </div>
                </div>
                <div class="col-span-2 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-light text-white lg:text-xl">
                                王雲五先生畢生勤學好讀，飽讀中外名著，著作等身，可謂有腳的百科全書。<br><br>
                                我們完善保存了雲五先生重要著作手稿、書法作品與各式珍貴照片、文物等，供後人認識這位中國近代史上重要的出版巨擘。
                            </p>
                        </div>
                        <div class="flex">
                            <a href="https://collection.yunwu.org.tw:5443"
                               class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">了解更多</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End collections -->

    <!-- Start volunteer -->
    <section class="md:py-24 bg-red-300 bg-no-repeat bg-bottom-right bg-contain md:bg-cover md:bg-center"
             id="volunteers"
             style="background-image: url('/yunwu/img/bg_volunteers.webp');">
        <div class="max-w-(--breakpoint-xl) px-4 pb-8 mx-auto lg:pb-24 lg:px-6 ">
            <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
                志工參與</h2>
            <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto mb-32 lg:grid lg:grid-cols-4 lg:py-24">
                <div class="col-span-1 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                我們熱情歡迎願為文化推廣盡一份心力的朋友加入雲五基金會，無論是課程協助、講座服務還是會務推動，都需要滿懷熱情的你們才能完成，現在就加入我們吧！</p>
                        </div>
                        <div class="flex">
                            <a href="{{ route('yunwu.volunteer') }}"
                               class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200
                                font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">
                                了解更多</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End volunteer -->

    <!-- Start donations -->
    <section class="md:py-24 bg-green-500 bg-no-repeat bg-top-left bg-contain md:bg-cover md:bg-center" id="donations"
             style="background-image: url('/yunwu/img/bg_donations.webp');">
        <div class="max-w-(--breakpoint-xl) px-4 pb-8 mx-auto lg:py-24 lg:px-6">
            <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-white lg:mb-8 lg:text-5xl">
                支持我們</h2>
            <div class="items-center max-w-(--breakpoint-xl) px-4 py-8 mx-auto lg:grid lg:grid-cols-4  lg:py-24">
                <div class="col-span-3 mb-8">
                </div>
                <div class="col-span-1 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                文化推廣需要長期灌溉，我們不斷邀請各類專家分享知識，提升參與者的知性視野。懇請每個支持我們理念的朋友，幫助我一起進步。我們將善用您的每一分捐款，致力推動基金會各項業務
                                <br>
                                您的資助，將成為我們最重要的養分，也將讓教育改革的腳步，持續而堅定。</p>
                        </div>
                        <div class="flex">
                            <a href="{{ route('yunwu.donation') }}"
                               class="text-white bg-transparent hover:bg-lime-400 focus:ring-4 focus:ring-purple-200 font-medium rounded-lg text-lg px-5 py-2.5 text-center mx-auto border border-gray-200">支持我們</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End donations -->

</x-yunwu.index>