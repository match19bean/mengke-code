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

function buildSampleEpubBinary(): string
{
    $tempPath = tempnam(sys_get_temp_dir(), 'epub_');
    expect($tempPath)->not->toBeFalse();

    $zip = new ZipArchive();
    $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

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
        <li><a href="chapter1.xhtml">Chapter 1</a></li>
      </ol>
    </nav>
  </body>
</html>
HTML);

    $zip->addFromString('OEBPS/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
    $zip->addFromString('OEBPS/styles.css', 'body { font-size: 16px; }');
    $zip->close();

    $epubBinary = file_get_contents($tempPath);
    expect($epubBinary)->not->toBeFalse();
    @unlink($tempPath);

    return $epubBinary;
}

it('regenerates chunk package during cache prep when pkg lacks chunks', function () {
    Storage::fake('s3-ebook-unlocking');
    $slug = 'demo-'.strtolower(bin2hex(random_bytes(4)));
    $eisbn = '978'.str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);

    $company = Company::factory()->create([
        'slug' => $slug,
        'type' => CompanyTypeEnum::EC,
    ]);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'eisbn'      => $eisbn,
        'type'       => ProductTypeEnum::EPUB_FLOATING,
    ]);

    $path = "/{$company->slug}/{$product->eisbn}/";
    Storage::disk('s3-ebook-unlocking')->deleteDirectory("{$company->slug}/{$product->eisbn}");
    Storage::disk('s3-ebook-unlocking')->put($path . $product->eisbn . '.epub', buildSampleEpubBinary());
    Storage::disk('s3-ebook-unlocking')->put(
        $path . $product->eisbn . '.pkg.json',
        json_encode(['files' => []], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    );

    $product->ebook()->create([
        'total_pages' => 1,
        'location'    => '[]',
    ]);

    mock(AWSService::class)
        ->shouldReceive('getKmsDataKey')
        ->andReturn(new DataKey(str_repeat('a', 32), 'cipher'));

    mock(AwsKmsService::class)
        ->shouldReceive('generateDataKey')
        ->andReturn(new KmsDataKey(str_repeat('a', 32), 'cipher'));

    $service = app(EBookService::class);
    $service->setEpub($product)->prepareFileSizeAndCache(isDailyCheck: false);

    $pkgPath = "{$company->slug}/{$product->eisbn}/{$product->eisbn}.pkg.json";
    $pkgPayload = json_decode(Storage::disk('s3-ebook-unlocking')->get($pkgPath), true);

    expect($pkgPayload)->toBeArray()
        ->and($pkgPayload)->toHaveKey('files');

    $chapter = collect($pkgPayload['files'])->firstWhere('path', 'OEBPS/chapter1.xhtml');
    expect($chapter)->toBeArray()
        ->and($chapter['chunk_id'])->not->toBeNull();

    $chunkPath = "{$company->slug}/{$product->eisbn}/chunks/{$chapter['chunk_id']}.json";
    expect(Storage::disk('s3-ebook-unlocking')->exists($chunkPath))->toBeTrue();
});
