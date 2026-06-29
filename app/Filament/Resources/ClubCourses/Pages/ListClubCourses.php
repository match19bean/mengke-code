<?php

namespace App\Filament\Resources\ClubCourses\Pages;

use App\Filament\Resources\ClubCourses\ClubCourseResource;
use App\Filament\Resources\Courses\Pages\ListCourses;

class ListClubCourses extends ListCourses
{
    protected static string $resource = ClubCourseResource::class;
}
