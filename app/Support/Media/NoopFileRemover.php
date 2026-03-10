<?php

namespace App\Support\Media;

use Illuminate\Contracts\Filesystem\Factory;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\FileRemover\FileRemover;

/**
 * No-op file remover for development; prevents deleting files from remote disks.
 */
class NoopFileRemover implements FileRemover
{
    public function removeAllFiles(Media $media): void
    {
    }

    public function removeFile(string $path, string $disk): void
    {
    }

    public function removeResponsiveImages(Media $media, string $conversionName): void
    {
    }

    public function __construct(Filesystem $mediaFileSystem, Factory $filesystem)
    {
    }
}
