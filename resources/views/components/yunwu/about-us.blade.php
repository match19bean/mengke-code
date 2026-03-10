<x-yunwu.index>
    <x-slot:title>{{ $title }}</x-slot>
    <x-slot:description>{{ $description }}</x-slot>

    <section
            id="about-us"
            class="bg-red-300 bg-contain bg-bottom-right bg-no-repeat py-24 md:bg-cover md:bg-center"
            style="background-image: url('/yunwu/img/aboutus-bg1.webp')"
    >
        <div class="mx-auto max-w-(--breakpoint-xl) px-4 pb-8 lg:px-6 lg:pt-32">
            <h2
                    class="mb-6 py-12 text-center text-3xl font-extrabold tracking-tight text-black lg:mb-8 lg:text-5xl lg:text-white"
            >
                關於我們
            </h2>
            <div
                    class="mx-auto max-w-(--breakpoint-xl) items-center px-4 py-8 lg:grid lg:grid-cols-4 lg:gap-16 lg:px-6 lg:py-24 xl:gap-24"
            >
                <div class="col-span-2 col-start-2 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                王雲五先生以自學成名，是二十世紀重要學者、思想家、教育家、出版家和政治家。九歲起只受五年左右私塾教育，
                                其後利用夜間學習英文。二十一歲購得《大英百科全書》三十五鉅冊，三年之內閱讀一遍，不僅奠定英文根基，
                                也開展一生廣闊弘偉的學術規模。又利用餘暇修習美國萬國函授學校「土木工程科」以及拉沙爾函授大學「法律科」課程。
                                曾言：「所謂為學，並非必在學校中為之，最主要的還是在於立志發奮養成求知的興趣。」
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                王雲五先生一生提倡自動自發的研究精神，他說：「教育之目的，在養成學生自動研究之能力與興趣者，
                                較灌輸知識於學生遠為重要。」自學成功的典範，鼓舞許多青年學子。
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                王雲五先生領導商務印書館歷經艱困，終成為世界重要出版公司，又發明「四角號碼檢字法」、「中外圖書統一分類法」，
                                編印出版各類重要叢書、文庫，積極興辦各種文教事業，弘揚舊學，倡導新知。雲五先生之博學，胡適稱其為有腳的百科全書，
                                說他是一個完全自修成功的人才，讀書最多最好。
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                財團法人台北市王雲五基金會，是由王雲五先生出資，成立於1972年6月。秉持本會的成立宗旨「推廣文化、普及教育」，
                                發揚王雲五先生的自學精神，推動社會自學風氣，希冀社會大眾在求知、事業、甚至人生的各種領域和範圍中，
                                藉由王雲五先生的自學精神，進而建立一生受用的自學力。
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section
            id="mission1"
            class="bg-red-300 bg-contain bg-bottom-right bg-no-repeat md:bg-cover md:bg-center md:py-24"
            style="background-image: url('/yunwu/img/aboutus-bg2.webp')"
    >
        <div class="mx-auto max-w-(--breakpoint-xl) px-4 pb-8">
            <div
                    class="mx-auto max-w-(--breakpoint-xl) items-center px-4 lg:grid lg:grid-cols-5 lg:gap-12 lg:px-6 xl:gap-12"
            >
                <div class="col-span-2 col-start-1 mb-8">
                    <h2
                            class="mb-8 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-4xl lg:text-white"
                    >
                        我們的使命 - 普及教育
                    </h2>
                    <h3
                            class="mb-2 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-3xl lg:text-white"
                    >
                        設立偏遠地區學校圖書館基金
                    </h3>
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                在台灣，國民教育雖讓各地學童都有學校可讀，卻仍存在嚴重的教學資源不均問題，特別在偏遠地區及非山非市學校，
                                教學資源與課外讀物的不足，都需要外界投入心力，協助豐富孩子吸取知識的管道，提升弱勢學童的學習環境。
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-span-2 col-start-1 mb-8">
                    <h3
                            class="mb-2 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-3xl lg:text-white"
                    >
                        設立自學獎學金
                    </h3>
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                雲五先生一生提倡自動自發的學習，是自學成功的典範。基金會為發揚雲五先生之精神，鼓勵各大專院校學子培養自學的能力，
                                特設「王雲五先生自學獎學金」，期勉年輕學子培養探索知識的熱情，享受學習新知的樂趣。
                            </p>
                        </div>
                        <div class="flex">
                            <a
                                    href="{{ route('yunwu.donation') }}"
                                    class="mx-auto rounded-lg border border-gray-200 bg-transparent px-5 py-2.5 text-center text-lg font-medium text-white hover:bg-lime-400 focus:ring-4 focus:ring-purple-200"
                            >
                                支持我們
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section
            id="mission2"
            class="bg-red-300 bg-contain bg-bottom-right bg-no-repeat md:bg-cover md:bg-center md:py-24"
            style="background-image: url('/yunwu/img/aboutus-bg3.webp')"
    >
        <div class="mx-auto max-w-(--breakpoint-xl) px-4 pb-8">
            <div
                    class="mx-auto max-w-(--breakpoint-xl) items-center px-4 lg:flex lg:grid lg:grid-cols-3 lg:items-start lg:gap-12 lg:px-6 xl:gap-12"
            >
                <div>
                    <h2
                            class="mb-8 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-4xl lg:text-white"
                    >
                        我們的使命 - 文化推廣
                    </h2>
                    <h3
                            class="mb-2 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-3xl lg:text-white"
                    >
                        國際自學力論壇
                    </h3>
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                王雲五先生曾說：「教育之目的，在養成學生自動研究之能力與興趣者，較灌輸知識於學生遠為重要。」
                                本基金會為延續王雲五先生的自學精神，於108年舉辦第一屆「2019王雲五國際自學力論壇」，
                                邀請不同領域的學者與自學有成者，藉由分享研究、交流自身自學經驗等，讓民眾能更了解自學之道。
                            </p>
                        </div>
                    </div>
                </div>
                <div>
                    <h3
                            class="mb-4 mt-20 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-3xl lg:text-white"
                    >
                        推動社會自學風氣
                    </h3>
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                自學力目前已普遍受到學術界、教育界、家長與學生的重視，本會將出版自學力相關論文及書籍、整合自學相關數位資料，
                                期望普及自學精神與方法，造福群倫。
                            </p>
                        </div>
                    </div>
                </div>
                <div>
                    <h3
                            class="mb-4 mt-20 py-2 text-left text-3xl font-extrabold tracking-tight text-black lg:text-3xl lg:text-white"
                    >
                        舉辦文化活動與課程
                    </h3>
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                如：帶領國小兒童書寫春聯的「春節揮毫」活動；課程有科普學習、AI機器人營隊等讓孩子從多元學習中尋找學習的興趣；
                                同時不定期舉辦文學經典、歷史專題等講座，為自學進修者與學子一個提升文化素養的平台。
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section
            class="bg-red-300 bg-contain bg-bottom-right bg-no-repeat md:bg-cover md:bg-center md:py-24"
            style="background-image: url('/yunwu/img/aboutus-bg4.webp')"
    >
        <div class="mx-auto max-w-(--breakpoint-xl) px-4 pb-8 lg:px-6 lg:pt-32">
            <h2
                    class="mb-6 py-12 text-center text-3xl font-extrabold tracking-tight text-black lg:mb-8 lg:text-5xl lg:text-white"
            >
                董事會成員
            </h2>
            <div
                    class="mx-auto max-w-(--breakpoint-xl) items-center px-4 py-8 lg:grid lg:grid-cols-4 lg:gap-16 lg:px-6 lg:py-24 xl:gap-24"
            >
                <div class="col-span-2 col-start-1 mb-8">
                    <div class="text-gray-500 sm:text-lg">
                        <div class="text-gray-500 sm:text-lg">
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                王春申 董事長｜臺灣商務印書館董事長兼總經理
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                曾濟群 董事｜法鼓山社會大學 校長
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                閻&nbsp;&nbsp;&nbsp;初 董事｜世界書局股份有限公司董事長兼總經理
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                劉伯恩 董事｜內湖長春診所院長
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                何飛鵬 董事｜城邦出版集團首席執行長
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                周傳芳 董事｜金石堂圖書股份有限公司 董事長
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                趙政岷 董事｜時報文化企業股份有限公司 董事長
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                陳孟侃 董事｜台大醫院新竹台大分院主任
                            </p>
                            <p class="mb-8 font-semibold text-white lg:text-xl">
                                劉艾琳 董事｜臺灣商務印書館資訊行銷總監
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-yunwu.index>
