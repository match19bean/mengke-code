<?php

use App\Enums\CompanyTypeEnum;
use App\Enums\ProductTypeEnum;
use App\Models\Company;
use App\Models\Product;
use App\Services\AWS\AWSService;
use App\Services\AWS\DataKey;
use App\Services\EBook\EBookService;
use CptwAndYunwu\EpubReader\Services\AwsKmsService;
use CptwAndYunwu\EpubReader\Support\DataKey as KmsDataKey;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\mock;

it('stores chunk files and mapping when packaging epub', function () {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570537185',
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $tempPath = tempnam(sys_get_temp_dir(), 'epub_');
    expect($tempPath)->not->toBeFalse();

    $zip = new \ZipArchive();
    $zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

    $zip->addFromString('META-INF/container.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="urn:oasis:names:tc:opendocument:xmlns:container" version="1.0">
  <rootfiles>
    <rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/>
  </rootfiles>
</container>
XML);

    $zip->addFromString('OEBPS/content.opf', <<<'XML'
<?xml version="1.0"?>
<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="BookId">
  <manifest>
    <item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/>
    <item id="chap1" href="chapter1.xhtml" media-type="application/xhtml+xml"/>
    <item id="css" href="styles.css" media-type="text/css"/>
    <item id="img1" href="images/Smith%2C_Craig_A-.jpg" media-type="image/jpeg"/>
  </manifest>
  <spine>
    <itemref idref="chap1"/>
  </spine>
</package>
XML);

    $zip->addFromString('OEBPS/nav.xhtml', <<<'HTML'
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
  <body>
    <nav epub:type="toc">
      <ol>
        <li>
          <a href="chapter1.xhtml">Chapter 1</a>
          <ol>
            <li><a href="chapter1.xhtml#section-1">Section 1</a></li>
          </ol>
        </li>
      </ol>
    </nav>
  </body>
</html>
HTML);

    $zip->addFromString('OEBPS/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
    $zip->addFromString('OEBPS/styles.css', 'body { font-size: 16px; }');
    $zip->addFromString('OEBPS/images/Smith,_Craig_A-.jpg', 'fake-image');
    $zip->close();

    $epubBinary = file_get_contents($tempPath);
    expect($epubBinary)->not->toBeFalse();
    @unlink($tempPath);

    $path = "/{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->put($path . $product->eisbn . '.epub', $epubBinary);

    mock(AWSService::class)
        ->shouldReceive('getKmsDataKey')
        ->andReturn(new DataKey(str_repeat('a', 32), 'cipher'));

    mock(AwsKmsService::class)
        ->shouldReceive('generateDataKey')
        ->andReturn(new KmsDataKey(str_repeat('a', 32), 'cipher'));

    $service = app(EBookService::class);
    $service->setEpub($product)->setEpubEncrypt();

    $pkgPath = "{$company->slug}/{$product->eisbn}/{$product->eisbn}.pkg.json";
    $pkgPayload = json_decode(Storage::disk('s3-ebook-unlocking')->get($pkgPath), true);

    $chapter = collect($pkgPayload['files'])->firstWhere('path', 'OEBPS/chapter1.xhtml');
    expect($chapter)->not->toBeNull()
        ->and($chapter['chunk_id'])->not->toBeNull()
        ->and($chapter['sha256'])->not->toBeNull();

    $chunkPath = "{$company->slug}/{$product->eisbn}/chunks/{$chapter['chunk_id']}.json";
    expect(Storage::disk('s3-ebook-unlocking')->exists($chunkPath))->toBeTrue();

    $image = collect($pkgPayload['files'])->firstWhere('path', 'OEBPS/images/Smith%2C_Craig_A-.jpg');
    expect($image)->not->toBeNull()
        ->and($image['chunk_id'])->not->toBeNull()
        ->and($image['size'])->toBeGreaterThan(0);

    $imageChunkPath = "{$company->slug}/{$product->eisbn}/chunks/{$image['chunk_id']}.json";
    expect(Storage::disk('s3-ebook-unlocking')->exists($imageChunkPath))->toBeTrue();

    $manifestPath = "{$company->slug}/{$product->eisbn}/{$product->eisbn}.manifest.json";
    $manifestPayload = json_decode(Storage::disk('s3-ebook-unlocking')->get($manifestPath), true);

    expect($manifestPayload)
        ->toHaveKeys(['metadata', 'resources', 'spine', 'toc', 'files', 'start_pack'])
        ->and($manifestPayload['metadata']['title'])->toBe($product->title)
        ->and($manifestPayload['toc'])->toBeArray()
        ->and($manifestPayload['toc'])->not->toBeEmpty()
        ->and($manifestPayload['files'])->toBeArray()
        ->and($manifestPayload['files'])->not->toBeEmpty();
});
