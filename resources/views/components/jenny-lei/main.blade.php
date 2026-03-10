<x-jenny-lei.index>
    <x-slot:title>{{ $title }}</x-slot>
    <x-slot:description>{{ $description }}</x-slot>

    <!-- banner start -->
    <div id="home" class="container-fluid py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-auto">
                    <div class="owl-carousel banner-carousel position-relative">
                        @foreach ($ads as $ad)
                            <div class="banner-item">
                                <div class="col-24">
                                    @if ($ad->url)
                                        <a
                                                href="{{ $ad->url }}"
                                                style="width: 100%"
                                                @if($ad->is_target_blank)target="_black"@endif
                                        >
                                            {{ $ad->getFirstMedia('ad')?->img('webp', ['alt' => $ad->title]) }}
                                        </a>
                                    @else
                                        {{ $ad->getFirstMedia('ad')?->img('webp', ['alt' => $ad->title]) }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- banner End -->

    <!-- INFO Start -->
{{--    <div id="info" class="container-fluid py-5">--}}
{{--        <div class="container">--}}
{{--            <div class="row mx-1">--}}
{{--                <div class="alert alert-info fs-5" role="alert">--}}
{{--                    致各位同業診所：<br>--}}
{{--                    我們知道，晨昕診所的好口碑可能讓您有些焦慮，但假冒病人留負評、冒名造謠、無中生事，並不能解決焦慮。<br>--}}
{{--                    若此類行為持續，晨昕的律師大軍將隨時上場。<br>--}}
{{--                    醫療這條路已經夠難，不如抬頭挺胸，與晨昕一起成為讓人驕傲與敬重的醫生。<br>--}}
{{--                    最後，如果您對目前的工作環境不滿，歡迎申請加入晨昕團隊～<br>--}}
{{--                    PS: 病人們請放心，晨昕專注的永遠是您的健康與笑容 😊<br>--}}
{{--                    晨昕診所 敬上--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}
    <!-- INFO End -->

    <!-- About Start -->
    <div id="about" class="container-fluid py-5">
        <div class="container">
            <div class="row gx-5">
                <div class="col-lg-5 mb-lg-0 mb-5">
                    <div class="position-relative h-100">
                        <img
                                class="position-absolute w-100 h-100 lazy rounded"
                                style="object-fit: cover"
                                data-original="{{ asset('jenny-lei/img/about.jpg') }}"
                                alt="晨昕診所"
                        />
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="mb-4">
                        <h5
                                class="d-inline-block text-uppercase border-bottom border-5 text-custom"
                        >
                            關於我們
                        </h5>
                        <h1 class="index">晨昕診所</h1>
                    </div>
                    <div class="alert alert-info fs-5" role="alert">
                        ⭐本院為糖尿病共照網認證機構⭐<br>
                        智抗糖「糖尿病好診所」推薦名單
                    </div>
                    <p style="font-size: 1.2rem">
                        秉持『以人為本』的精神 ，在專業醫師的帶領下，
                        <br />
                        持續實踐最優質的醫療技術與最貼心的人性化服務👨🏻‍
                        <br />
                        無論是慢性醫療或保健需求等，
                        <br />
                        用心聆聽與關懷每一位患者並提供最適當的醫療方案，
                        <br />
                        始終為健康著想🫶
                        <br />
                        空間寬敞明亮，
                        <br />
                        提供舒適整潔的看診環境，
                        <br />
                        打造全新醫療體驗💡
                        <br />
                        希望大家多多支持與鼓勵
                    </p>
                    <div class="border-1 rounded-1 border border-gray-200 p-3">
                        <div class="d-grid gap-2">
                            <a
                                    class="btn btn-info fw-normal"
                                    href="https://pinmed.co/clinic/8xizpqgz?openAppointment=true"
                            >
                                預約看診
                            </a>
                        </div>
                    </div>
                    <div class="row g-3 pt-3">
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 512 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M128 176a128 128 0 1 1 256 0 128 128 0 1 1 -256 0zM391.8 64C359.5 24.9 310.7 0 256 0S152.5 24.9 120.2 64L64 64C28.7 64 0 92.7 0 128L0 448c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-320c0-35.3-28.7-64-64-64l-56.2 0zM296 224c0-10.6-4.1-20.2-10.9-27.4l33.6-78.3c3.5-8.1-.3-17.5-8.4-21s-17.5 .3-21 8.4L255.7 184c-22 .1-39.7 18-39.7 40c0 22.1 17.9 40 40 40s40-17.9 40-40z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    專業減重
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 320 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M32.1 29.3C33.5 12.8 47.4 0 64 0L256 0c16.6 0 30.5 12.8 31.9 29.3l14 168.4c6 72-42.5 135.2-109.9 150.6l0 99.6 48 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-80 0-80 0c-17.7 0-32-14.3-32-32s14.3-32 32-32l48 0 0-99.6C60.6 333 12.1 269.8 18.1 197.8l14-168.4zm56 98.7l143.8 0-5.3-64L93.4 64l-5.3 64z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    糖尿病
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 448 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M416 0C400 0 288 32 288 176l0 112c0 35.3 28.7 64 64 64l32 0 0 128c0 17.7 14.3 32 32 32s32-14.3 32-32l0-128 0-112 0-208c0-17.7-14.3-32-32-32zM64 16C64 7.8 57.9 1 49.7 .1S34.2 4.6 32.4 12.5L2.1 148.8C.7 155.1 0 161.5 0 167.9c0 45.9 35.1 83.6 80 87.7L80 480c0 17.7 14.3 32 32 32s32-14.3 32-32l0-224.4c44.9-4.1 80-41.8 80-87.7c0-6.4-.7-12.8-2.1-19.1L191.6 12.5c-1.8-8-9.3-13.3-17.4-12.4S160 7.8 160 16l0 134.2c0 5.4-4.4 9.8-9.8 9.8c-5.1 0-9.3-3.9-9.8-9L127.9 14.6C127.2 6.3 120.3 0 112 0s-15.2 6.3-15.9 14.6L83.7 151c-.5 5.1-4.7 9-9.8 9c-5.4 0-9.8-4.4-9.8-9.8L64 16zm48.3 152l-.3 0-.3 0 .3-.7 .3 .7z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    高血壓
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 512 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M228.3 469.1L47.6 300.4c-4.2-3.9-8.2-8.1-11.9-12.4l87 0c22.6 0 43-13.6 51.7-34.5l10.5-25.2 49.3 109.5c3.8 8.5 12.1 14 21.4 14.1s17.8-5 22-13.3L320 253.7l1.7 3.4c9.5 19 28.9 31 50.1 31l104.5 0c-3.7 4.3-7.7 8.5-11.9 12.4L283.7 469.1c-7.5 7-17.4 10.9-27.7 10.9s-20.2-3.9-27.7-10.9zM503.7 240l-132 0c-3 0-5.8-1.7-7.2-4.4l-23.2-46.3c-4.1-8.1-12.4-13.3-21.5-13.3s-17.4 5.1-21.5 13.3l-41.4 82.8L205.9 158.2c-3.9-8.7-12.7-14.3-22.2-14.1s-18.1 5.9-21.8 14.8l-31.8 76.3c-1.2 3-4.2 4.9-7.4 4.9L16 240c-2.6 0-5 .4-7.3 1.1C3 225.2 0 208.2 0 190.9l0-5.8c0-69.9 50.5-129.5 119.4-141C165 36.5 211.4 51.4 244 84l12 12 12-12c32.6-32.6 79-47.5 124.6-39.9C461.5 55.6 512 115.2 512 185.1l0 5.8c0 16.9-2.8 33.5-8.3 49.1z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    高血脂
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 640 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M224 0a128 128 0 1 1 0 256A128 128 0 1 1 224 0zM178.3 304l91.4 0c20.6 0 40.4 3.5 58.8 9.9C323 331 320 349.1 320 368c0 59.5 29.5 112.1 74.8 144L29.7 512C13.3 512 0 498.7 0 482.3C0 383.8 79.8 304 178.3 304zM352 368a144 144 0 1 1 288 0 144 144 0 1 1 -288 0zm144-80c-8.8 0-16 7.2-16 16l0 64c0 8.8 7.2 16 16 16l48 0c8.8 0 16-7.2 16-16s-7.2-16-16-16l-32 0 0-48c0-8.8-7.2-16-16-16z"
                                    />
                                </svg>
                                <h2 class="index mb-0">代謝症候群</h2>
                                <small class="d-block text-primary"></small>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 448 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M224 256A128 128 0 1 0 224 0a128 128 0 1 0 0 256zm-96 55.2C54 332.9 0 401.3 0 482.3C0 498.7 13.3 512 29.7 512l388.6 0c16.4 0 29.7-13.3 29.7-29.7c0-81-54-149.4-128-171.1l0 50.8c27.6 7.1 48 32.2 48 62l0 40c0 8.8-7.2 16-16 16l-16 0c-8.8 0-16-7.2-16-16s7.2-16 16-16l0-24c0-17.7-14.3-32-32-32s-32 14.3-32 32l0 24c8.8 0 16 7.2 16 16s-7.2 16-16 16l-16 0c-8.8 0-16-7.2-16-16l0-40c0-29.8 20.4-54.9 48-62l0-57.1c-6-.6-12.1-.9-18.3-.9l-91.4 0c-6.2 0-12.3 .3-18.3 .9l0 65.4c23.1 6.9 40 28.3 40 53.7c0 30.9-25.1 56-56 56s-56-25.1-56-56c0-25.4 16.9-46.8 40-53.7l0-59.1zM144 448a24 24 0 1 0 0-48 24 24 0 1 0 0 48z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    慢性處方籤
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 576 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M48 0C21.5 0 0 21.5 0 48L0 256l144 0c8.8 0 16 7.2 16 16s-7.2 16-16 16L0 288l0 64 144 0c8.8 0 16 7.2 16 16s-7.2 16-16 16L0 384l0 80c0 26.5 21.5 48 48 48l217.9 0c-6.3-10.2-9.9-22.2-9.9-35.1c0-46.9 25.8-87.8 64-109.2l0-95.9L320 48c0-26.5-21.5-48-48-48L48 0zM152 64l16 0c8.8 0 16 7.2 16 16l0 24 24 0c8.8 0 16 7.2 16 16l0 16c0 8.8-7.2 16-16 16l-24 0 0 24c0 8.8-7.2 16-16 16l-16 0c-8.8 0-16-7.2-16-16l0-24-24 0c-8.8 0-16-7.2-16-16l0-16c0-8.8 7.2-16 16-16l24 0 0-24c0-8.8 7.2-16 16-16zM512 272a80 80 0 1 0 -160 0 80 80 0 1 0 160 0zM288 477.1c0 19.3 15.6 34.9 34.9 34.9l218.2 0c19.3 0 34.9-15.6 34.9-34.9c0-51.4-41.7-93.1-93.1-93.1l-101.8 0c-51.4 0-93.1 41.7-93.1 93.1z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    內科急慢性疾病
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                        <div class="col-sm-3 col-6">
                            <div class="rounded-circle bg-light py-4 text-center">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 640 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="custom-color mb-3 d-inline-block"
                                        style="width: 3em; height: 3em; vertical-align: -0.125em;"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M320 0a40 40 0 1 1 0 80 40 40 0 1 1 0-80zm44.7 164.3L375.8 253c1.6 13.2-7.7 25.1-20.8 26.8s-25.1-7.7-26.8-20.8l-4.4-35-7.6 0-4.4 35c-1.6 13.2-13.6 22.5-26.8 20.8s-22.5-13.6-20.8-26.8l11.1-88.8L255.5 181c-10.1 8.6-25.3 7.3-33.8-2.8s-7.3-25.3 2.8-33.8l27.9-23.6C271.3 104.8 295.3 96 320 96s48.7 8.8 67.6 24.7l27.9 23.6c10.1 8.6 11.4 23.7 2.8 33.8s-23.7 11.4-33.8 2.8l-19.8-16.7zM40 64c22.1 0 40 17.9 40 40l0 40 0 80 0 40.2c0 17 6.7 33.3 18.7 45.3l51.1 51.1c8.3 8.3 21.3 9.6 31 3.1c12.9-8.6 14.7-26.9 3.7-37.8l-15.2-15.2-32-32c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0l32 32 15.2 15.2c0 0 0 0 0 0l25.3 25.3c21 21 32.8 49.5 32.8 79.2l0 78.9c0 26.5-21.5 48-48 48l-66.7 0c-17 0-33.3-6.7-45.3-18.7L28.1 393.4C10.1 375.4 0 351 0 325.5L0 224l0-64 0-56C0 81.9 17.9 64 40 64zm560 0c22.1 0 40 17.9 40 40l0 56 0 64 0 101.5c0 25.5-10.1 49.9-28.1 67.9L512 493.3c-12 12-28.3 18.7-45.3 18.7L400 512c-26.5 0-48-21.5-48-48l0-78.9c0-29.7 11.8-58.2 32.8-79.2l25.3-25.3c0 0 0 0 0 0l15.2-15.2 32-32c12.5-12.5 32.8-12.5 45.3 0s12.5 32.8 0 45.3l-32 32-15.2 15.2c-11 11-9.2 29.2 3.7 37.8c9.7 6.5 22.7 5.2 31-3.1l51.1-51.1c12-12 18.7-28.3 18.7-45.3l0-40.2 0-80 0-40c0-22.1 17.9-40 40-40z"
                                    />
                                </svg>
                                <h6 class="mb-0">
                                    預防保健健檢套餐
                                    <small class="d-block text-primary"></small>
                                </h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row gx-5 my-5">
                <div class="col-lg-9">
                    <img
                            class="w-100 h-100 lazy rounded"
                            data-original="{{ asset('jenny-lei/img/info1.webp') }}"
                            alt="晨昕診所正面外觀"
                    />
                </div>
                <div class="col-lg-3">
                    <img
                            class="w-100 h-100 lazy rounded"
                            data-original="{{ asset('jenny-lei/img/info2.webp') }}"
                            alt="晨昕診所招牌"
                    />
                </div>
            </div>
        </div>
        <div class="container my-4">
            <h2 class="text-center">門診時間表</h2>
            <table class="schedule-table table">
                <thead>
                <tr>
                    <th style="text-align: right" colspan="8">國定例假日休息</th>
                </tr>
                <tr>
                    <th>時間/星期</th>
                    <th>一</th>
                    <th>二</th>
                    <th>三</th>
                    <th>四</th>
                    <th>五</th>
                    <th>六</th>
                    <th>日</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <th>
                        上午
                        <br />
                        09:00-12:30
                    </th>
                    <td class="circle">李泳姿</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">李泳姿</td>
                    <td rowspan="3" class="text-center align-middle">
                        休
                        <br />
                        診
                    </td>
                </tr>
                <tr>
                    <th>
                        下午
                        <br />
                        16:00-18:00
                    </th>
                    <td class="circle">李泳姿</td>
                    <td class="circle">何國榮</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">何國榮</td>
                    <td class="circle">李泳姿</td>
                    <td class="" rowspan="2">
                        休
                        <br />
                        診
                    </td>
                </tr>
                <tr>
                    <th>
                        晚上
                        <br />
                        18:00-21:00
                    </th>
                    <td class="circle">李泳姿</td>
                    <td class="circle">何國榮</td>
                    <td class="circle">李泳姿</td>
                    <td class="circle">何國榮</td>
                    <td class="circle">李泳姿</td>
                </tr>
                </tbody>
            </table>
            <div>
                身心科門診：每月第一、第三週週六早上，身心科：何志培醫師，採全預約制
                <br />
                身心科服務內容：從小孩、成人到老人的各種身心疾患的心理諮商
            </div>
        </div>
    </div>
    <!-- About End -->

    <!-- Team Start -->
    <div id="team" class="container-fluid py-5">
        <div class="container">
            <div class="mx-auto mb-5 text-center" style="max-width: 500px">
                <h5 class="d-inline-block text-uppercase border-bottom border-5 text-custom">
                    團隊成員
                </h5>
            </div>
            <div class="owl-carousel team-carousel position-relative">
                @foreach ($teamLists as $member)
                    <div class="team-item">
                        <div class="row g-0 overflow-hidden rounded bg-light">
                            <div class="col-12 col-sm-5 h-100">
                                <img
                                        class="img-fluid lazy"
                                        style="object-fit: fill"
                                        data-original="{{ $member->getFirstMediaUrl('news', 'webp') }}"
                                        alt="{{ $member->title }}"
                                />
                            </div>
                            <div class="col-12 col-sm-7 h-100 d-flex flex-column">
                                <div class="p-4">
                                    <h3>{{ $member->title }}</h3>
                                    <div class="m-0">
                                        <x-tiptap :content="$member->content" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!-- Team End -->

    <!-- News Start -->
    <div id="news" class="container-fluid py-5">
        <div class="container">
            <div class="mx-auto mb-5 text-center" style="max-width: 500px">
                <h5 class="d-inline-block text-uppercase border-bottom border-5 text-custom">
                    最新消息
                </h5>
            </div>
            <div class="row g-5">
                @foreach ($news as $item)
                    <div class="col-lg-6">
                        <div class="overflow-hidden rounded bg-light">
                            @if ($item->getFirstMedia('news'))
                                {{ $item->getFirstMedia('news')?->img('webp', ['alt' => $item->title, 'width' => '100%', 'height' => '400px']) }}
                            @else
                                <img
                                        class="lazy"
                                        width="100%"
                                        height="400px"
                                        data-original="{{ asset('jenny-lei/img/news-default.webp') }}"
                                        alt="{{ $item->title }}"
                                />
                            @endif
                            <div class="p-4">
                                <a
                                        class="h3 d-block mb-3"
                                        style="height: 100px"
                                        href="{{ route('jenny.news.show', ['id' => $item->id]) }}"
                                >
                                    {{ Str::limit($item->title) }}
                                </a>
                                <p class="m-0">{!! $item->short_content !!}</p>
                            </div>
                            <div class="d-flex justify-content-between border-top p-4">
                                <div class="d-flex align-items-center">
                                    <img
                                            class="rounded-circle lazy belongs-to-employee-img me-2"
                                            width="25"
                                            height="25"
                                            data-original="{{ $item->belongsToEmployee->getFirstMediaUrl('news', 'webp') }}"
                                            alt="{{ $item->belongsToEmployee->title }}"
                                    />
                                    <small>{{ $item->belongsToEmployee->title }}</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <small class="ms-3">建立日期：{{ $item->start_date }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!-- News End -->

    <!-- Contact Start -->
    <div id="contactus" class="container-fluid pt-5">
        <div class="container">
            <div class="mx-auto mb-5 text-center" style="max-width: 500px">
                <h5 class="d-inline-block text-uppercase border-bottom border-5 text-custom">
                    聯絡我們
                </h5>
            </div>
            <div class="row g-5 mb-5">
                <div class="col-lg-4">
                    <div
                            class="d-flex flex-column align-items-center justify-content-center rounded bg-light text-center"
                            style="height: 200px"
                    >
                        <div
                                class="d-flex align-items-center justify-content-center rounded-circle mb-4 bg-custom"
                                style="width: 100px; height: 70px; transform: rotate(-15deg)"
                        >
                            <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 448 512"
                                    aria-hidden="true"
                                    focusable="false"
                                    class="text-white d-inline-block"
                                    style="width: 2em; height: 2em; vertical-align: -0.125em; transform: rotate(15deg)"
                                    fill="currentColor"
                            >
                                <path
                                        d="M429.6 92.1c4.9-11.9 2.1-25.6-7-34.7s-22.8-11.9-34.7-7l-352 144c-14.2 5.8-22.2 20.8-19.3 35.8s16.1 25.8 31.4 25.8l176 0 0 176c0 15.3 10.8 28.4 25.8 31.4s30-5.1 35.8-19.3l144-352z"
                                />
                            </svg>
                        </div>
                        <h6 class="mb-0">台北市中山區復興北路350號3樓</h6>
                    </div>
                </div>
                <div class="col-lg-4">
                    <a class="text-decoration-none text-body pe-3" href="tel:0225181268">
                        <div
                                class="d-flex flex-column align-items-center justify-content-center rounded bg-light text-center"
                                style="height: 200px"
                        >
                            <div
                                    class="d-flex align-items-center justify-content-center rounded-circle mb-4 bg-custom"
                                    style="width: 100px; height: 70px; transform: rotate(-15deg)"
                            >
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 512 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="text-white d-inline-block"
                                        style="width: 2em; height: 2em; vertical-align: -0.125em; transform: rotate(15deg)"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M164.9 24.6c-7.7-18.6-28-28.5-47.4-23.2l-88 24C12.1 30.2 0 46 0 64C0 311.4 200.6 512 448 512c18 0 33.8-12.1 38.6-29.5l24-88c5.3-19.4-4.6-39.7-23.2-47.4l-96-40c-16.3-6.8-35.2-2.1-46.3 11.6L304.7 368C234.3 334.7 177.3 277.7 144 207.3L193.3 167c13.7-11.2 18.4-30 11.6-46.3l-40-96z"
                                    />
                                </svg>
                            </div>
                            <h6 class="mb-0">02-2518-1268</h6>
                        </div>
                    </a>
                </div>
                <div class="col-lg-4">
                    <a
                            class="text-decoration-none text-body pe-3"
                            href="mailto:leiwengchi@gmail.com"
                    >
                        <div
                                class="d-flex flex-column align-items-center justify-content-center rounded bg-light text-center"
                                style="height: 200px"
                        >
                            <div
                                    class="d-flex align-items-center justify-content-center rounded-circle mb-4 bg-custom"
                                    style="width: 100px; height: 70px; transform: rotate(-15deg)"
                            >
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 512 512"
                                        aria-hidden="true"
                                        focusable="false"
                                        class="text-white d-inline-block"
                                        style="width: 2em; height: 2em; vertical-align: -0.125em; transform: rotate(15deg)"
                                        fill="currentColor"
                                >
                                    <path
                                            d="M64 208.1L256 65.9 448 208.1l0 47.4L289.5 373c-9.7 7.2-21.4 11-33.5 11s-23.8-3.9-33.5-11L64 255.5l0-47.4zM256 0c-12.1 0-23.8 3.9-33.5 11L25.9 156.7C9.6 168.8 0 187.8 0 208.1L0 448c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-239.9c0-20.3-9.6-39.4-25.9-51.4L289.5 11C279.8 3.9 268.1 0 256 0z"
                                    />
                                </svg>
                            </div>
                            <h6 class="mb-0">leiwengchi@gmail.com</h6>
                        </div>
                    </a>
                </div>
            </div>
            <div class="row">
                <div class="col-12" style="height: 400px">
                    <div class="position-relative h-100">
                        <iframe
                                style="border: 0; width: 100%; height: 350px"
                                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3614.233863070999!2d121.54393459999999!3d25.0600615!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3442abe46125fcb9%3A0x4a4c6cf29a6e996e!2zMTA0Nzjlj7DljJfluILkuK3lsbHljYDlvqnoiIjljJfot68zNTDomZ8z5qiT!5e0!3m2!1szh-TW!2stw!4v1718851999581!5m2!1szh-TW!2stw"
                                allowfullscreen=""
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Contact End -->
</x-jenny-lei.index>
