<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <section class="pt-24 bg-gray-50">
        <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-black lg:mb-8 lg:text-5xl">
            支持我們</h2>
        <div class="max-w-(--breakpoint-xl) px-4 py-8 mx-auto space-y-12 lg:space-y-20 lg:px-6 border-t border-gray-200">
            <div class="items-center gap-8 lg:grid lg:grid-cols-2 xl:gap-16">
                <div class="text-gray-500 sm:text-lg">
                    <h2 class="mb-4 text-3xl font-extrabold tracking-tight text-gray-900 ">捐款帳號</h2>
                    <p class="mb-8 font-light lg:text-xl lg:py-4">
                        戶名：財團法人台北市王雲五基金會<br>
                        銀行代碼：玉山銀行(808)<br>
                        帳號：0554-940-014955</p>
                    <h3 class="mb-4 text-3xl font-semibold pt-8 space-y-5 border-t border-gray-200 my-7">王雲五先生自學獎學金</h3>
                    <p class="mb-8 font-light lg:text-xl">
                        王雲五先生一生提倡自動自發的精神，他說：「教育之目的，在養成學生自動研究之能力與興趣者，較灌輸知識於學生遠為重要。」
                        是自學成功的典範，鼓舞許多青年學子。
                        王雲五基金會為鼓勵各大專院校學子培養自學的能力，於2018年開始舉辦「王雲五先生自學獎學金」，申請者需先提出自學企畫案，
                        通過審核後於隔年1月1號開始執行自學企畫，於6月30日結束，並在8月底繳交自學成果報告書與影片，
                        於9月初參加自學成果展發表自己的成果。歡迎您一同加入，讓更多青年學子受惠。.</p>
                </div>
                <img class="lazy hidden w-full mb-4 rounded-lg lg:mb-0 lg:flex lg:pt-48" data-original="{{ asset('yunwu/img/scholarship-main.webp') }}"
                     alt="王雲五先生自學獎學金">
            </div>
            <!-- Row -->
            <div class="items-center gap-8 lg:grid lg:grid-cols-2 xl:gap-16">
                <img class="lazy hidden w-full mb-4 rounded-lg lg:mb-0 lg:flex lg:pt-12" data-original="{{ asset('yunwu/img/donations-library.webp') }}"
                     alt="國民小學圖書館基金">
                <div class="text-gray-500 sm:text-lg">
                    <h3 class="mb-4 text-3xl font-semibold pt-8 space-y-5 border-t border-gray-200 my-7">國民小學圖書館基金</h3>
                    <p class="mb-8 font-light lg:text-xl">
                        改善生活需從教育著手，而偏遠地區的經濟環境普遍偏低，孩子的文化刺激不足，在孩子還在發展階段時，閱讀會豐富孩子的心靈，
                        培養孩子的眼界，同時也是吸取知識的來源，王雲五基金會誠摯的邀請您，一起讓這些孩童生活更加多采多姿。</p>
                </div>

            </div>
        </div>

    </section>
</x-yunwu.index>