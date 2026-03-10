<?php

use CptwAndYunwu\EpubReader\Services\CloudfrontUrlService;
use Illuminate\Support\Facades\File;

function writeTestCloudfrontKey(): string
{
    $resource = openssl_pkey_new([
        'private_key_bits' => 1024,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);

    if ($resource === false) {
        throw new RuntimeException('Failed to generate CloudFront key.');
    }

    $privateKey = '';
    if (! openssl_pkey_export($resource, $privateKey)) {
        throw new RuntimeException('Failed to export CloudFront key.');
    }

    $path = tempnam(sys_get_temp_dir(), 'cf_key_');
    File::put($path, $privateKey);

    return $path;
}

it('throws exception when cloudfront config is missing', function () {
    config([
        'epub-reader.cloudfront.domain'           => '',
        'epub-reader.cloudfront.key_pair_id'      => '',
        'epub-reader.cloudfront.private_key_path' => '',
    ]);

    $service = new CloudfrontUrlService();

    expect(fn () => $service->signUrl('/epub/file.epub', 60))
        ->toThrow(RuntimeException::class, 'CloudFront config is missing.');
});

it('generates signed url when config is valid', function () {
    $keyPath = writeTestCloudfrontKey();
    config([
        'epub-reader.cloudfront.domain'           => 'https://cdn.example.com/',
        'epub-reader.cloudfront.key_pair_id'      => 'TESTKEY',
        'epub-reader.cloudfront.private_key_path' => $keyPath,
    ]);

    $service = new CloudfrontUrlService();
    $url = $service->signUrl('epub/file.epub', 60);

    File::delete($keyPath);

    expect($url)->toContain('https://cdn.example.com/epub/file.epub')
        ->and($url)->toContain('Key-Pair-Id=TESTKEY')
        ->and($url)->toContain('Signature=');
});

it('resolves cloudfront path with leading slash', function () {
    $service = new CloudfrontUrlService();

    expect($service->resolvePath('epub/file.epub'))->toBe('/epub/file.epub')
        ->and($service->resolvePath('/epub/file.epub'))->toBe('/epub/file.epub');
});

it('checks if cloudfront is enabled', function () {
    config(['epub-reader.cloudfront.enabled' => false]);
    $service = new CloudfrontUrlService();
    expect($service->shouldUseCloudfront())->toBeFalse();

    config(['epub-reader.cloudfront.enabled' => true]);
    expect($service->shouldUseCloudfront())->toBeTrue();
});
