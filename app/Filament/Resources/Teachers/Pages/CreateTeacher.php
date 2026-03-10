<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Filament\Resources\Teachers\TeacherResource;
use App\Models\Teacher;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property Teacher $record
 */

class CreateTeacher extends CreateRecord
{
    use CreateWithSpatieMediaUpload;
    protected static string $resource = TeacherResource::class;
}
