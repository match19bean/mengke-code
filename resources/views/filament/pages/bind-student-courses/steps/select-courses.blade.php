<div class="space-y-6">
    <div class="space-y-3">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">單課卡片（點擊加入下方清單）</h3>
            <label class="w-full md:w-80">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input x-model.debounce.250ms="courseSearch" type="search" placeholder="搜尋課程名稱" />
                </x-filament::input.wrapper>
            </label>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <template x-for="course in pagedCourses" :key="`course-${course.id}`">
                <button
                    type="button"
                    x-on:click="toggleCourse(course.id, course.title)"
                    class="w-full rounded-xl border p-3 text-left transition
                        border-gray-200 bg-white hover:border-primary-300 dark:border-gray-700 dark:bg-gray-900"
                    :class="hasSelected(courseIds, course.id) ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/30' : ''"
                >
                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="course.title"></p>
                </button>
            </template>
            <p x-show="pagedCourses.length === 0" class="col-span-full text-sm text-gray-500 dark:text-gray-400">找不到符合條件的課程</p>
        </div>
        <div class="fi-pagination grid grid-cols-[1fr_auto_1fr] items-center gap-x-3">
            <button type="button" x-on:click="prevCoursePage" x-bind:disabled="coursePage <= 1" class="fi-btn fi-pagination-previous-btn justify-self-start relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">上一頁</button>
            <span class="fi-pagination-overview text-sm font-medium text-gray-700 dark:text-gray-200">第 <span x-text="coursePage"></span> / <span x-text="courseTotalPages"></span> 頁</span>
            <button type="button" x-on:click="nextCoursePage" x-bind:disabled="coursePage >= courseTotalPages" class="fi-btn fi-pagination-next-btn col-start-3 justify-self-end relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">下一頁</button>
        </div>
    </div>

    <div class="space-y-3">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">課程包卡片（點擊加入下方清單）</h3>
            <label class="w-full md:w-80">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input x-model.debounce.250ms="courseBundleSearch" type="search" placeholder="搜尋課程包名稱" />
                </x-filament::input.wrapper>
            </label>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <template x-for="bundle in pagedCourseBundles" :key="`bundle-${bundle.id}`">
                <button
                    type="button"
                    x-on:click="toggleCourseBundle(bundle.id, bundle.title)"
                    class="w-full rounded-xl border p-3 text-left transition
                        border-gray-200 bg-white hover:border-primary-300 dark:border-gray-700 dark:bg-gray-900"
                    :class="hasSelected(courseBundleIds, bundle.id) ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/30' : ''"
                >
                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="bundle.title"></p>
                </button>
            </template>
            <p x-show="pagedCourseBundles.length === 0" class="col-span-full text-sm text-gray-500 dark:text-gray-400">找不到符合條件的課程包</p>
        </div>
        <div class="fi-pagination grid grid-cols-[1fr_auto_1fr] items-center gap-x-3">
            <button type="button" x-on:click="prevCourseBundlePage" x-bind:disabled="courseBundlePage <= 1" class="fi-btn fi-pagination-previous-btn justify-self-start relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">上一頁</button>
            <span class="fi-pagination-overview text-sm font-medium text-gray-700 dark:text-gray-200">第 <span x-text="courseBundlePage"></span> / <span x-text="courseBundleTotalPages"></span> 頁</span>
            <button type="button" x-on:click="nextCourseBundlePage" x-bind:disabled="courseBundlePage >= courseBundleTotalPages" class="fi-btn fi-pagination-next-btn col-start-3 justify-self-end relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">下一頁</button>
        </div>
    </div>

    <div class="space-y-3 rounded-xl border border-dashed border-gray-300 p-4 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">已選課程</h3>
        <div class="flex flex-wrap gap-2">
            <template x-for="id in courseIds" :key="`selected-course-${id}`">
                <button
                    type="button"
                    x-on:click="remove('courseIds', id)"
                    class="rounded-full bg-primary-100 px-3 py-1 text-xs font-medium text-primary-800 hover:bg-primary-200 dark:bg-primary-900/40 dark:text-primary-200"
                >
                    <span x-text="`${selectedCourseLabels[id] ?? ('課程 #' + id)} ×`"></span>
                </button>
            </template>
            <p x-show="courseIds.length === 0" class="text-sm text-gray-500 dark:text-gray-400">尚未選擇單課</p>
        </div>

        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">已選課程包</h3>
        <div class="flex flex-wrap gap-2">
            <template x-for="id in courseBundleIds" :key="`selected-bundle-${id}`">
                <button
                    type="button"
                    x-on:click="remove('courseBundleIds', id)"
                    class="rounded-full bg-success-100 px-3 py-1 text-xs font-medium text-success-800 hover:bg-success-200 dark:bg-success-900/40 dark:text-success-200"
                >
                    <span x-text="`${selectedCourseBundleLabels[id] ?? ('課程包 #' + id)} ×`"></span>
                </button>
            </template>
            <p x-show="courseBundleIds.length === 0" class="text-sm text-gray-500 dark:text-gray-400">尚未選擇課程包</p>
        </div>
    </div>
</div>
