<?php

namespace App\Traits;

use App\Models\Media;
use Illuminate\Support\Carbon;

trait CreateWithSpatieMediaUpload
{
    protected function afterCreate(): void
    {
        Media::query()->where('model_id', '0')
            ->where('model_type', $this->getModel())
            ->whereNotNull('custom_properties->user_id')
            ->whereDate('created_at', '>=', Carbon::today())
            ->update(['model_id' => $this->record->id, 'custom_properties' => []]);
    }
}
