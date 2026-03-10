<?php

namespace App\Filament\Resources\Teachers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\Teachers\TeacherResource;
use Filament\Resources\Pages\ListRecords;

class ListTeachers extends ListRecords
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
