<?php

namespace App\Filament\Resources\CourseBundles\Pages;

use App\Filament\Resources\CourseBundles\CourseBundleResource;
use App\Traits\FilamentRedirect;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourseBundle extends EditRecord
{
    use FilamentRedirect;

    protected static string $resource = CourseBundleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
