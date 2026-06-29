<?php

namespace App\Filament\Resources\CourseChapters\Pages;

use App\Enums\CourseTypeEnum;
use App\Filament\Resources\ClubCourses\ClubCourseResource;
use App\Filament\Resources\CourseChapters\CourseChapterResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Models\CourseChapter;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourseChapter extends EditRecord
{
    protected static string $resource = CourseChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToCourse')
                ->label('返回課程')
                ->url(function (): string {
                    /** @var CourseChapter $chapter */
                    $chapter = $this->record;

                    if ($chapter->course?->type === CourseTypeEnum::Club) {
                        return ClubCourseResource::getUrl('edit', ['record' => $chapter->course_id]);
                    }

                    return CourseResource::getUrl('edit', ['record' => $chapter->course_id]);
                }),
            DeleteAction::make(),
        ];
    }
}
