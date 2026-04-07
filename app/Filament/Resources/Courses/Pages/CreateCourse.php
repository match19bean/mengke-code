<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateCourse extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = CourseResource::class;
}
