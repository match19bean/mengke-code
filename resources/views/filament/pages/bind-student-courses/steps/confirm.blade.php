<div class="space-y-6">
    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">實際將綁定的課程（含課程包拆包）</h3>
        <ul class="mt-3 space-y-2 text-sm text-gray-700 dark:text-gray-200">
            <template x-for="course in resolvedCoursesForConfirm" :key="`resolved-course-${course.id}`">
                <li class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-900">
                    <p class="font-medium text-gray-900 dark:text-white" x-text="course.title"></p>
                    <p x-show="course.sourceBundles.length > 0" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        來自課程包：<span x-text="course.sourceBundles.join('、')"></span>
                    </p>
                </li>
            </template>
            <li x-show="resolvedCoursesForConfirm.length === 0" class="text-gray-500 dark:text-gray-400">尚未選擇任何課程或課程包</li>
        </ul>
    </div>

    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">將套用的學員</h3>
        <ul class="mt-3 space-y-2 text-sm text-gray-700 dark:text-gray-200">
            <template x-for="id in studentIds" :key="`confirm-student-${id}`">
                <li class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-900"><span x-text="selectedStudentLabels[id] ?? '學員'"></span></li>
            </template>
            <li x-show="studentIds.length === 0" class="text-gray-500 dark:text-gray-400">尚未選擇學員</li>
        </ul>
        @error('studentIds')
            <p class="mt-3 text-sm text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>
