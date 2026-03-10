<?php

namespace App\Filament\Resources\FilamentComments\Pages;

use App\Filament\Resources\FilamentComments\FilamentCommentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFilamentComment extends CreateRecord
{
    protected static string $resource = FilamentCommentResource::class;
}
