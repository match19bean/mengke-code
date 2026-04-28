<?php

namespace App\Filament\Resources\UserStudents\Pages;

use App\Filament\Resources\UserStudents\UserStudentResource;
use App\Models\UserStudent;
use App\Services\CourseEnrollmentResolver;
use App\Traits\FilamentRedirect;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUserStudent extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = UserStudentResource::class;

    protected function afterSave(): void
    {
        $this->syncResolvedCourses();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    private function syncResolvedCourses(): void
    {
        if (! $this->record instanceof UserStudent) {
            return;
        }

        $state = $this->form->getRawState();

        $selectedCourseIds = is_array($state['courses'] ?? null) ? $state['courses'] : [];
        $selectedBundleIds = is_array($state['course_bundle_ids'] ?? null) ? $state['course_bundle_ids'] : [];

        $resolvedCourseIds = app(CourseEnrollmentResolver::class)
            ->resolveCourseIds($selectedCourseIds, $selectedBundleIds);

        $this->record->courses()->sync($resolvedCourseIds);
    }
}
