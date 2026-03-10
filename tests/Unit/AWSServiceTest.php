<?php

use App\Services\AWS\AWSService;
use Aws\Kms\KmsClient;
use Aws\Laravel\AwsFacade;
use Aws\Result;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();

    config()->set('project.aws_cloudfront_expire_minutes', 1);
    config()->set('aws.key_pair_id', 'test-key-pair');
    config()->set('aws.private_key_name', 'cloudfront.pem');
    config()->set('filesystems.disks.s3-ebook-unlocking', [
        'driver'     => 's3',
        'key'        => 'test-key',
        'secret'     => 'test-secret',
        'region'     => 'ap-northeast-1',
        'bucket'     => 'test-bucket',
        'url'        => 'https://cdn.example.com',
        'kms_key_id' => 'test-kms-key',
    ]);
});

afterEach(function () {
    Mockery::close();
});

function setKmsClient(AWSService $service, KmsClient $kmsClient): void
{
    $property = new ReflectionProperty(AWSService::class, 'kmsClient');
    $property->setAccessible(true);
    $property->setValue($service, $kmsClient);
}

it('快取 CloudFront 簽章網址', function () {
    $cloudfrontClient = Mockery::mock();
    $expectedPath = storage_path('app/aws/cloudfront.pem');

    $cloudfrontClient->shouldReceive('getSignedUrl')
        ->once()
        ->withArgs(function (array $arguments) use ($expectedPath) {
            expect($arguments['url'])->toBe('https://cdn.example.com/file.pdf');
            expect($arguments['private_key'])->toBe($expectedPath);
            expect($arguments['key_pair_id'])->toBe('test-key-pair');

            return true;
        })
        ->andReturn('signed-url');

    AwsFacade::shouldReceive('createClient')
        ->once()
        ->with('cloudfront')
        ->andReturn($cloudfrontClient);

    $service = new AWSService();

    $first = $service->getCloudfrontSignUrl('cloudfront:cache', '/file.pdf');
    $second = $service->getCloudfrontSignUrl('cloudfront:cache', '/file.pdf');

    expect($first)->toBe('signed-url');
    expect($second)->toBe('signed-url');
});

it('與 KMS 互動產生並解密資料金鑰', function () {
    $kmsMock = Mockery::mock(KmsClient::class);

    $dataKeyResult = new Result([
        'CiphertextBlob' => 'cipher',
        'Plaintext'      => 'plain-data',
    ]);
    $decryptResult = new Result(['Plaintext' => 'plain-data']);

    $kmsMock->shouldReceive('generateDataKey')
        ->once()
        ->with([
            'KeyId'   => 'test-kms-key',
            'KeySpec' => 'AES_256',
        ])
        ->andReturn($dataKeyResult);

    $kmsMock->shouldReceive('decrypt')
        ->once()
        ->with(['CiphertextBlob' => 'ciphertext'])
        ->andReturn($decryptResult);

    $service = new AWSService();
    setKmsClient($service, $kmsMock);

    $dataKey = $service->getKmsDataKey();
    $plain = $service->getKmsDecrypt('ciphertext');

    expect($dataKey->ciphertextBlob)->toBe('cipher');
    expect($dataKey->plaintext)->toBe('plain-data');
    expect($plain)->toBe('plain-data');
});
