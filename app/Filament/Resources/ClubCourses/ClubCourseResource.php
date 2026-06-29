<?php

namespace App\Filament\Resources\ClubCourses;

use App\Enums\CourseTypeEnum;
use App\Filament\Resources\ClubCourses\Pages\CreateClubCourse;
use App\Filament\Resources\ClubCourses\Pages\EditClubCourse;
use App\Filament\Resources\ClubCourses\Pages\ListClubCourses;
use App\Filament\Resources\Courses\CourseResource;

class ClubCourseResource extends CourseResource
{
    protected static CourseTypeEnum $courseType = CourseTypeEnum::Club;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return '俱樂部';
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListClubCourses::route('/'),
            'create' => CreateClubCourse::route('/create'),
            'edit'   => EditClubCourse::route('/{record}/edit'),
        ];
    }
}
