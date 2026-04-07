<?php

namespace App\Filament\Resources\UserStudents\Pages;

use App\Filament\Resources\UserStudents\UserStudentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUserStudents extends ListRecords
{
    protected static string $resource = UserStudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
