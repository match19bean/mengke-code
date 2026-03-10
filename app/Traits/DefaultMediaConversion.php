<?php

namespace App\Traits;

use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait DefaultMediaConversion
{
    use InteractsWithMedia;

    public function registerMediaConversions(?Media $media = null): void
    {
        $driver = config('media-library.image_driver', 'gd');

        if (
            ($driver === 'gd' && ! extension_loaded('gd'))
            || ($driver === 'imagick' && ! extension_loaded('imagick'))
        ) {
            return;
        }

        $this->addMediaConversion('webp')
            ->withResponsiveImages()
            ->format('webp')
            ->optimize();
    }
}
