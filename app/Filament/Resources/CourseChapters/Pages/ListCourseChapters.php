<?php

namespace App\Filament\Resources\CourseChapters\Pages;

use App\Filament\Resources\CourseChapters\CourseChapterResource;
use Filament\Resources\Pages\ListRecords;

class ListCourseChapters extends ListRecords
{
    protected static string $resource = CourseChapterResource::class;
}
