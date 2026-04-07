<?php

namespace App\Filament\Resources\UserStudents\Pages;

use App\Filament\Resources\UserStudents\UserStudentResource;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

class CreateUserStudent extends CreateRecord
{
    use FilamentRedirect;

    protected static string $resource = UserStudentResource::class;
}
