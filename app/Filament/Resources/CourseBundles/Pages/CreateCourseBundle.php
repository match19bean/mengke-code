<?php

namespace App\Filament\Resources\CourseBundles\Pages;

use App\Filament\Resources\CourseBundles\CourseBundleResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseBundle extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = CourseBundleResource::class;
}
