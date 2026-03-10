<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use App\Models\News;
use App\Traits\CreateWithSpatieMediaUpload;
use App\Traits\FilamentRedirect;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property News $record
 */
class CreateNews extends CreateRecord
{
    use FilamentRedirect;
    use CreateWithSpatieMediaUpload;
    protected static string $resource = NewsResource::class;
}
