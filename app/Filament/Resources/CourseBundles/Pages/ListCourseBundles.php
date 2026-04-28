<?php

namespace App\Filament\Resources\CourseBundles\Pages;

use App\Filament\Resources\CourseBundles\CourseBundleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourseBundles extends ListRecords
{
    protected static string $resource = CourseBundleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
