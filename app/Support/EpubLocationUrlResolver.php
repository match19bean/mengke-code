<?php

namespace App\Support;

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use Illuminate\Support\Facades\URL;
use RuntimeException;

class EpubLocationUrlResolver
{
    public static function resolve(EbookableContract $ebookable): string
    {
        $relativeUrl = URL::temporarySignedRoute(
            'platform.ebook.internal.get-location',
            now()->addMinutes(5),
            ['productId' => (string) $ebookable->getEbookId()],
            absolute: false,
        );

        if ($relativeUrl === '') {
            throw new RuntimeException('Failed to generate relative signed URL for ebook location.');
        }

        $baseUrl = (string) config('project.ebook_location_base_url');
        if ($baseUrl === '') {
            $baseUrl = (string) config('app.url');
        }

        if ($baseUrl === '') {
            throw new RuntimeException('Missing base URL for ebook location resolver.');
        }

        return rtrim($baseUrl, '/') . $relativeUrl;
    }
}
