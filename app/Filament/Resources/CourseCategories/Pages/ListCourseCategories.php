<?php

namespace App\Filament\Resources\CourseCategories\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\CourseCategories\CourseCategoryResource;
use Filament\Resources\Pages\ListRecords;

class ListCourseCategories extends ListRecords
{
    protected static string $resource = CourseCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
