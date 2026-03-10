<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:description>{{ $description }}</x-slot:description>

    <section class="pt-24 bg-gray-50">
        <h2 class="py-12 mb-6 text-3xl font-extrabold tracking-tight text-center text-black lg:mb-8 lg:text-5xl">
            志工參與</h2>
        <div class="max-w-(--breakpoint-xl) px-4 py-8 mx-auto space-y-12 lg:space-y-20 lg:px-6 border-t border-gray-200">
            <div class="items-center gap-8 lg:grid lg:grid-cols-2 xl:gap-16">
                <div class="text-gray-500 sm:text-lg">
                    <h2 class="mb-4 text-3xl font-extrabold tracking-tight text-gray-900 ">聯絡方式</h2>
                    <p>
                        <a href="mailto:service@yunwu.org.tw">服務信箱：service@yunwu.org.tw</a>
                    </p>
                    <p>
                        <a href="tel:0223621574">電話：(02)2362-1574</a>
                    </p>
                    <h3 class="mb-4 text-3xl font-semibold pt-8 space-y-5  my-7">
                        伸出你的雙手，掌握自學力，<br>
                        用你的內心，感受文化力。</h3>
                    <p class="mb-8 font-light lg:text-xl">
                        王雲五基金會每年所舉辦的藝文活動、講座等等，都歡迎熱請的您加入我們。</p>
                    <p class="mb-8 font-light lg:text-xl">
                        1.招募對象：<br>
                        一、年滿18歲以上，可配合排班且體能可負荷者。<br>
                        二、具備服務熱忱，樂於與人群互動者。<br>
                        三、主動積極、有學習意願且能持續服務一年以上者。</p>
                    <p class="mb-8 font-light lg:text-xl">
                        2.服務內容：<br>
                        一、王雲五紀念館館藏文物整理歸檔。<br>
                        二、成果展或活動講座協助幫忙。.</p>
                </div>
                <img class="lazy hidden w-full mb-4 rounded-lg lg:mb-0 lg:flex lg:pt-48" data-original="{{ asset('yunwu/img/scholarship-main.webp') }}"
                     alt="王雲五先生自學獎學金">
            </div>
        </div>

    </section>
</x-yunwu.index>