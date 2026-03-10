<?php

use App\Models\Company;
use App\Models\Product;
use App\Services\EBook\EpubFrontendParityValidationService;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    config(['epub-reader.storage.disk' => 'local']);
});

it('passes all core checks when epub has toc spine metadata and manifest', function (): void {
    $product = fakeEpubProduct('PASS-001');

    Storage::disk('local')->put(
        'publisher/PASS-001/PASS-001.epub',
        buildEpubBinary([
            'withToc'         => true,
            'withMetadata'    => true,
            'withSpine'       => true,
            'withManifest'    => true,
            'writingModeMeta' => 'vertical-rl',
        ])
    );

    $result = app(EpubFrontendParityValidationService::class)->validate($product);

    expect($result['tocOutcome'])->toBe('通過')
        ->and($result['spineOutcome'])->toBe('通過')
        ->and($result['metadataOutcome'])->toBe('通過')
        ->and($result['manifestOutcome'])->toBe('通過')
        ->and($result['writingMode'])->toBe('直式')
        ->and($result['finalVerifiedOutcome'])->toBe('通過');
});

it('fails toc check with the same message when toc is missing', function (): void {
    $product = fakeEpubProduct('FAIL-TOC-001');

    Storage::disk('local')->put(
        'publisher/FAIL-TOC-001/FAIL-TOC-001.epub',
        buildEpubBinary([
            'withToc'      => false,
            'withMetadata' => true,
            'withSpine'    => true,
            'withManifest' => true,
        ])
    );

    $result = app(EpubFrontendParityValidationService::class)->validate($product);

    expect($result['tocOutcome'])->toBe('目錄檔案缺失，請檢查TOC檔案並補上目錄，並確認每個章節的連結(href)是否正確指向內容頁面')
        ->and($result['finalVerifiedOutcome'])->toBe('不通過');
});

/**
 * @param  array{withToc: bool, withMetadata: bool, withSpine: bool, withManifest: bool, writingModeMeta?: string}  $options
 */
function buildEpubBinary(array $options): string
{
    $withToc = $options['withToc'];
    $withMetadata = $options['withMetadata'];
    $withSpine = $options['withSpine'];
    $withManifest = $options['withManifest'];
    $writingModeMeta = $options['writingModeMeta'] ?? '';

    $tempFile = tempnam(sys_get_temp_dir(), 'epub-test-');
    $zip = new \ZipArchive();
    $zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

    $zip->addFromString('META-INF/container.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container">
  <rootfiles>
    <rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/>
  </rootfiles>
</container>
XML);

    $metadataBlock = '';
    if ($withMetadata) {
        $metadataBlock = "\n      <dc:title>測試書名</dc:title>\n      <dc:creator>作者A</dc:creator>\n      <dc:language>zh-TW</dc:language>\n      <dc:publisher>測試出版社</dc:publisher>\n      <dc:date>2026-02-10</dc:date>";

        if ($writingModeMeta !== '') {
            $metadataBlock .= "\n      <meta property=\"rendition:writing-mode\">{$writingModeMeta}</meta>";
        }
    }

    $manifestBlock = '';
    if ($withManifest) {
        $manifestBlock .= "\n      <item id=\"ch1\" href=\"ch1.xhtml\" media-type=\"application/xhtml+xml\"/>";

        if ($withToc) {
            $manifestBlock .= "\n      <item id=\"nav\" href=\"nav.xhtml\" media-type=\"application/xhtml+xml\" properties=\"nav\"/>";
        }
    }

    $spineBlock = '';
    if ($withSpine) {
        $spineBlock = "\n      <itemref idref=\"ch1\"/>";
    }

    $opf = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="bookid" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <metadata>{$metadataBlock}
  </metadata>
  <manifest>{$manifestBlock}
  </manifest>
  <spine>{$spineBlock}
  </spine>
</package>
XML;

    $zip->addFromString('OEBPS/content.opf', $opf);
    $zip->addFromString('OEBPS/ch1.xhtml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<html xmlns="http://www.w3.org/1999/xhtml"><head><title>c1</title></head><body><p>chapter 1</p></body></html>
XML);

    if ($withToc) {
        $zip->addFromString('OEBPS/nav.xhtml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<html xmlns="http://www.w3.org/1999/xhtml">
  <body>
    <nav epub:type="toc">
      <ol>
        <li><a href="ch1.xhtml">第一章</a></li>
      </ol>
    </nav>
  </body>
</html>
XML);
    }

    $zip->close();

    $binary = file_get_contents($tempFile);
    @unlink($tempFile);

    return is_string($binary) ? $binary : '';
}

function fakeEpubProduct(string $eisbn): Product
{
    $company = Company::factory()->make([
        'slug' => 'publisher',
    ]);

    $product = Product::factory()->make([
        'eisbn' => $eisbn,
    ]);

    $product->setRelation('company', $company);

    return $product;
}
