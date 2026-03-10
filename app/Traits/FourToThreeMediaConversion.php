<?php

namespace App\Traits;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait FourToThreeMediaConversion
{
    use InteractsWithMedia;

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->withResponsiveImages()
            ->fit(fit: Fit::FillMax, desiredWidth:  config('project.product_cover_width'), desiredHeight: config('project.product_cover_height'), backgroundColor: '#ffffff')
            ->format('webp')
            ->optimize();
    }
}
