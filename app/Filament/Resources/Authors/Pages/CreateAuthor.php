<?php

namespace App\Filament\Resources\Authors\Pages;

use App\Filament\Resources\Authors\AuthorResource;
use App\Models\Author;
use App\Traits\CreateWithSpatieMediaUpload;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property Author $record
 */

class CreateAuthor extends CreateRecord
{
    use CreateWithSpatieMediaUpload;
    protected static string $resource = AuthorResource::class;
}
