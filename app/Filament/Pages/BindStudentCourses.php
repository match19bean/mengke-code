<?php

namespace App\Filament\Pages;

use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\UserStudent;
use App\Services\CourseEnrollmentResolver;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Collection;

/**
 * @property-read Schema $form
 */
class BindStudentCourses extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-plus';

    protected static string | \UnitEnum | null $navigationGroup = '課程管理';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.bind-student-courses';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    /**
     * @var array<int, int>
     */
    public array $courseIds = [];

    /**
     * @var array<int, int>
     */
    public array $courseBundleIds = [];

    /**
     * @var array<int, int>
     */
    public array $studentIds = [];

    public static function getNavigationLabel(): string
    {
        return '批次選課綁定';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function getTitle(): string
    {
        return '批次選課綁定';
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'courseIds'         => ['array'],
            'courseIds.*'       => ['integer', 'exists:courses,id'],
            'courseBundleIds'   => ['array'],
            'courseBundleIds.*' => ['integer', 'exists:course_bundles,id'],
            'studentIds'        => ['required', 'array', 'min:1'],
            'studentIds.*'      => ['integer', 'exists:user_student,id'],
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Wizard::make([
                Step::make('選課程')
                    ->description('可同時挑選單課與課程包')
                    ->schema([
                        View::make('filament.pages.bind-student-courses.steps.select-courses'),
                    ]),
                Step::make('選學員')
                    ->description('從學員卡片挑選要綁定的對象')
                    ->schema([
                        View::make('filament.pages.bind-student-courses.steps.select-students'),
                    ]),
                Step::make('確認送出')
                    ->description('確認課程與學員清單後送出')
                    ->schema([
                        View::make('filament.pages.bind-student-courses.steps.confirm'),
                    ]),
            ])
                ->submitAction(new HtmlString('<button type="button" x-on:click="submitBindings" x-bind:disabled="submitting" x-bind:class="submitting ? &quot;opacity-70 cursor-not-allowed&quot; : &quot;&quot;" class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-color-custom fi-btn-color-primary fi-color-primary fi-size-md fi-btn-size-md gap-1.5 px-3 py-2 text-sm inline-grid shadow-sm bg-custom-600 text-white hover:bg-custom-500 focus-visible:ring-custom-500/50 dark:bg-custom-500 dark:hover:bg-custom-400 dark:focus-visible:ring-custom-400/50 fi-ac-action fi-ac-btn-action"><span class="fi-btn-label">送出綁定</span></button>')),
        ]);
    }

    public function bindCourses(): void
    {
        $this->validate();

        $resolvedCourseIds = app(CourseEnrollmentResolver::class)
            ->resolveCourseIds($this->courseIds, $this->courseBundleIds);

        if ($resolvedCourseIds === []) {
            Notification::make()
                ->warning()
                ->title('尚未選擇課程')
                ->body('請至少選擇一門單課或一個課程包。')
                ->send();

            return;
        }

        $students = UserStudent::query()
            ->whereIn('id', $this->studentIds)
            ->with('courses:id')
            ->get();

        $attachedCount = 0;

        foreach ($students as $student) {
            $existingCourseIds = $student->courses
                ->pluck('id')
                ->map(fn (int|string $courseId): int => (int) $courseId)
                ->all();

            $newCourseIds = collect($resolvedCourseIds)
                ->reject(fn (int $courseId): bool => in_array($courseId, $existingCourseIds, true))
                ->values();

            if ($newCourseIds->isEmpty()) {
                continue;
            }

            $syncPayload = $newCourseIds
                ->mapWithKeys(fn (int $courseId): array => [$courseId => ['enrolled_at' => now()]])
                ->all();

            $student->courses()->syncWithoutDetaching($syncPayload);
            $attachedCount += $newCourseIds->count();
        }

        Notification::make()
            ->success()
            ->title('綁定完成')
            ->body("已新增 {$attachedCount} 筆課程學員關聯。")
            ->send();

        $this->redirect(static::getUrl());
    }

    /**
     * @param  array<int, int|string>  $courseIds
     * @param  array<int, int|string>  $courseBundleIds
     * @param  array<int, int|string>  $studentIds
     */
    public function bindCoursesFromClient(array $courseIds, array $courseBundleIds, array $studentIds): void
    {
        $this->courseIds = collect($courseIds)
            ->map(fn (int|string $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $this->courseBundleIds = collect($courseBundleIds)
            ->map(fn (int|string $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $this->studentIds = collect($studentIds)
            ->map(fn (int|string $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $this->bindCourses();
    }


    public function toggleCourse(int $courseId): void
    {
        $this->courseIds = in_array($courseId, $this->courseIds, true)
            ? array_values(array_filter($this->courseIds, fn (int $id): bool => $id !== $courseId))
            : [...$this->courseIds, $courseId];
    }

    public function removeCourse(int $courseId): void
    {
        $this->courseIds = array_values(array_filter($this->courseIds, fn (int $id): bool => $id !== $courseId));
    }

    public function toggleCourseBundle(int $courseBundleId): void
    {
        $this->courseBundleIds = in_array($courseBundleId, $this->courseBundleIds, true)
            ? array_values(array_filter($this->courseBundleIds, fn (int $id): bool => $id !== $courseBundleId))
            : [...$this->courseBundleIds, $courseBundleId];
    }

    public function removeCourseBundle(int $courseBundleId): void
    {
        $this->courseBundleIds = array_values(array_filter($this->courseBundleIds, fn (int $id): bool => $id !== $courseBundleId));
    }

    public function toggleStudent(int $studentId): void
    {
        $this->studentIds = in_array($studentId, $this->studentIds, true)
            ? array_values(array_filter($this->studentIds, fn (int $id): bool => $id !== $studentId))
            : [...$this->studentIds, $studentId];
    }

    public function removeStudent(int $studentId): void
    {
        $this->studentIds = array_values(array_filter($this->studentIds, fn (int $id): bool => $id !== $studentId));
    }

    /**
     * @return array<int, string>
     */
    public function getCourseOptionsProperty(): array
    {
        return Course::query()
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getCourseBundleOptionsProperty(): array
    {
        return CourseBundle::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getStudentOptionsProperty(): array
    {
        return UserStudent::query()
            ->orderBy('display_name')
            ->get(['id', 'student_no', 'display_name'])
            ->mapWithKeys(function (UserStudent $student): array {
                $studentNo = $student->student_no !== null && $student->student_no !== ''
                    ? $student->student_no
                    : '未編學號';

                return [$student->id => "{$studentNo} {$student->display_name}"];
            })
            ->all();
    }

    /**
     * @return array<int, array{student_no: string, display_name: string, email: string}>
     */
    public function getStudentSearchIndexProperty(): array
    {
        return UserStudent::query()
            ->with('user:id,email')
            ->orderBy('display_name')
            ->get(['id', 'user_id', 'student_no', 'display_name'])
            ->mapWithKeys(function (UserStudent $student): array {
                return [
                    $student->id => [
                        'student_no'   => (string) ($student->student_no ?? ''),
                        'display_name' => (string) $student->display_name,
                        'email'        => (string) ($student->user?->email ?? ''),
                    ],
                ];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getSelectedCourseOptionsProperty(): array
    {
        return collect($this->courseIds)
            ->mapWithKeys(fn (int $id): array => [$id => $this->courseOptions[$id] ?? "課程 #{$id}"])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getSelectedCourseBundleOptionsProperty(): array
    {
        return collect($this->courseBundleIds)
            ->mapWithKeys(fn (int $id): array => [$id => $this->courseBundleOptions[$id] ?? "課程包 #{$id}"])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getSelectedStudentOptionsProperty(): array
    {
        return collect($this->studentIds)
            ->mapWithKeys(fn (int $id): array => [$id => $this->studentOptions[$id] ?? "學員 #{$id}"])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getResolvedCourseOptionsProperty(): array
    {
        $resolvedCourseIds = app(CourseEnrollmentResolver::class)
            ->resolveCourseIds($this->courseIds, $this->courseBundleIds);

        if ($resolvedCourseIds === []) {
            return [];
        }

        return Course::query()
            ->whereIn('id', $resolvedCourseIds)
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * @return array<int, array<int, int>>
     */
    public function getCourseBundleCourseIdsProperty(): array
    {
        /** @var Collection<int, array<int, int>> $courseIdsByBundle */
        $courseIdsByBundle = CourseBundle::query()
            ->with(['courses:id'])
            ->get(['id'])
            ->mapWithKeys(function (CourseBundle $bundle): array {
                return [
                    $bundle->id => $bundle->courses
                        ->pluck('id')
                        ->map(fn (int|string $courseId): int => (int) $courseId)
                        ->values()
                        ->all(),
                ];
            });

        return $courseIdsByBundle->all();
    }
}
