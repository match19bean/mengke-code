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

it('falls back to spine when ncx namespace not registered', function (): void {
    Storage::fake('s3-ebook-unlocking');

    $company = Company::factory()->create([
        'slug' => 'demo',
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => '9789570539999',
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

    // EPUB 2 with NCX (有 xmlns，導致套件無法解析)
    $zip->addFromString('OEBPS/content.opf', <<<'XML'
<?xml version="1.0"?>
<package xmlns="http://www.idpf.org/2007/opf" version="2.0" unique-identifier="BookId">
  <manifest>
    <item id="ncx" href="toc.ncx" media-type="application/x-dtbncx+xml"/>
    <item id="chap1" href="chapter1.xhtml" media-type="application/xhtml+xml"/>
  </manifest>
  <spine toc="ncx">
    <itemref idref="chap1"/>
  </spine>
</package>
XML);

    $zip->addFromString('OEBPS/toc.ncx', <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<ncx version="2005-1" xmlns="http://www.daisy.org/z3986/2005/ncx/">
  <navMap>
    <navPoint id="navPoint1">
      <navLabel><text>Chapter 1</text></navLabel>
      <content src="chapter1.xhtml"/>
      <navPoint id="navPoint2">
        <navLabel><text>Section 1</text></navLabel>
        <content src="chapter1.xhtml#section-1"/>
      </navPoint>
    </navPoint>
  </navMap>
</ncx>
XML);

    $zip->addFromString('OEBPS/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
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

    $manifestPath = "{$company->slug}/{$product->eisbn}/{$product->eisbn}.manifest.json";
    $manifestPayload = json_decode(Storage::disk('s3-ebook-unlocking')->get($manifestPath), true);

    // 套件 NCX 解析使用 '//navPoint' 但未註冊 xmlns，導致解析失敗
    // 故 fallback 到 Spine（使用檔名作為 label）
    expect($manifestPayload['toc'])->toHaveCount(1)
        ->and($manifestPayload['toc'][0]['label'])->toBe('chapter1.xhtml')
        ->and($manifestPayload['toc'][0]['href'])->toBe('OEBPS/chapter1.xhtml');
});
