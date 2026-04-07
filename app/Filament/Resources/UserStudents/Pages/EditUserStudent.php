<?php

namespace App\Filament\Resources\UserStudents\Pages;

use App\Filament\Resources\UserStudents\UserStudentResource;
use App\Traits\FilamentRedirect;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUserStudent extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = UserStudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
