<div class="space-y-6">
    <div class="space-y-3">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">學員卡片（點擊加入下方清單）</h3>
            <label class="w-full md:w-96">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input x-model.debounce.250ms="studentSearch" type="search" placeholder="搜尋學號、姓名或 Email" />
                </x-filament::input.wrapper>
            </label>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <template x-for="student in pagedStudents" :key="`student-${student.id}`">
                <button
                    type="button"
                    x-on:click="toggleStudent(student.id, student.label)"
                    class="w-full rounded-xl border p-3 text-left transition
                        border-gray-200 bg-white hover:border-primary-300 dark:border-gray-700 dark:bg-gray-900"
                    :class="hasSelected(studentIds, student.id) ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/30' : ''"
                >
                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="student.label"></p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="student.email !== ''" x-text="student.email"></p>
                </button>
            </template>
            <p x-show="pagedStudents.length === 0" class="col-span-full text-sm text-gray-500 dark:text-gray-400">找不到符合條件的學員</p>
        </div>
        <div class="fi-pagination grid grid-cols-[1fr_auto_1fr] items-center gap-x-3">
            <button type="button" x-on:click="prevStudentPage" x-bind:disabled="studentPage <= 1" class="fi-btn fi-pagination-previous-btn justify-self-start relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">上一頁</button>
            <span class="fi-pagination-overview text-sm font-medium text-gray-700 dark:text-gray-200">第 <span x-text="studentPage"></span> / <span x-text="studentTotalPages"></span> 頁</span>
            <button type="button" x-on:click="nextStudentPage" x-bind:disabled="studentPage >= studentTotalPages" class="fi-btn fi-pagination-next-btn col-start-3 justify-self-end relative inline-grid grid-flow-col items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 disabled:opacity-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20 dark:hover:bg-white/10">下一頁</button>
        </div>
    </div>

    <div class="space-y-3 rounded-xl border border-dashed border-gray-300 p-4 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">已選學員</h3>
        <div class="flex flex-wrap gap-2">
            <template x-for="id in studentIds" :key="`selected-student-${id}`">
                <button
                    type="button"
                    x-on:click="remove('studentIds', id)"
                    class="rounded-full bg-warning-100 px-3 py-1 text-xs font-medium text-warning-800 hover:bg-warning-200 dark:bg-warning-900/40 dark:text-warning-200"
                >
                    <span x-text="`${selectedStudentLabels[id] ?? '學員'} ×`"></span>
                </button>
            </template>
            <p x-show="studentIds.length === 0" class="text-sm text-gray-500 dark:text-gray-400">尚未選擇學員</p>
        </div>
        @error('studentIds')
            <p class="text-sm text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>
