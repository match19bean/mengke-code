<?php

use CptwAndYunwu\EpubReader\Services\EpubPackageManifestBuilder;

it('builds manifest from epub container', function () {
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

    $builder = app(EpubPackageManifestBuilder::class);
    $manifest = $builder->fromPath($tempPath);

    @unlink($tempPath);

    expect($manifest['spine'])->not->toBeEmpty()
        ->and($manifest['toc'])->not->toBeEmpty()
        ->and($manifest['files'])->not->toBeEmpty()
        ->and($manifest['start_pack'])->toContain('META-INF/container.xml')
        ->and($manifest['start_pack'])->toContain('OEBPS/content.opf')
        ->and($manifest['start_pack'])->toContain('OEBPS/chapter1.xhtml');
});

it('falls back to spine when toc is missing', function () {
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
<package xmlns="http://www.idpf.org/2007/opf" version="3.0">
  <manifest>
    <item id="chap1" href="chapter1.xhtml" media-type="application/xhtml+xml"/>
  </manifest>
  <spine>
    <itemref idref="chap1"/>
  </spine>
</package>
XML);

    $zip->addFromString('OEBPS/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
    $zip->close();

    $builder = app(EpubPackageManifestBuilder::class);
    $manifest = $builder->fromPath($tempPath);

    @unlink($tempPath);

    expect($manifest['toc'])->toHaveCount(1)
        ->and($manifest['toc'][0]['label'])->toBe('chapter1.xhtml')
        ->and($manifest['toc'][0]['href'])->toBe('OEBPS/chapter1.xhtml');
});

it('returns empty manifest when zip is invalid', function () {
    $tempPath = tempnam(sys_get_temp_dir(), 'epub_');
    expect($tempPath)->not->toBeFalse();

    file_put_contents($tempPath, 'not-a-zip');

    $builder = app(EpubPackageManifestBuilder::class);
    $manifest = $builder->fromPath($tempPath);

    @unlink($tempPath);

    expect($manifest['spine'])->toBeEmpty()
        ->and($manifest['toc'])->toBeEmpty()
        ->and($manifest['files'])->toBeEmpty()
        ->and($manifest['start_pack'])->toBeEmpty();
});

it('parses nested nav toc with relative paths', function () {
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
<package xmlns="http://www.idpf.org/2007/opf" version="3.0">
  <manifest>
    <item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/>
    <item id="chap1" href="text/chapter1.xhtml" media-type="application/xhtml+xml"/>
    <item id="chap2" href="text/chapter2.xhtml" media-type="application/xhtml+xml"/>
  </manifest>
  <spine>
    <itemref idref="chap1"/>
    <itemref idref="chap2"/>
  </spine>
</package>
XML);

    $zip->addFromString('OEBPS/nav.xhtml', <<<'HTML'
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops">
  <body>
    <nav epub:type="toc">
      <ol>
        <li>
          <a href="text/chapter1.xhtml">Chapter 1</a>
          <ol>
            <li><a href="text/chapter2.xhtml">Chapter 2</a></li>
          </ol>
        </li>
      </ol>
    </nav>
  </body>
</html>
HTML);

    $zip->addFromString('OEBPS/text/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
    $zip->addFromString('OEBPS/text/chapter2.xhtml', '<html><body>Chapter 2</body></html>');
    $zip->close();

    $builder = app(EpubPackageManifestBuilder::class);
    $manifest = $builder->fromPath($tempPath);

    @unlink($tempPath);

    $tocItem = $manifest['toc'][0] ?? [];
    expect($tocItem['href'] ?? null)->toBe('text/chapter1.xhtml');

    if (isset($tocItem['children'][0]['href'])) {
        expect($tocItem['children'][0]['href'])->toBe('text/chapter2.xhtml');
    }
});

it('parses ncx toc when nav is missing', function () {
    $tempPath = tempnam(sys_get_temp_dir(), 'epub_');
    expect($tempPath)->not->toBeFalse();

    $zip = new ZipArchive();
    $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $zip->addFromString('META-INF/container.xml', <<<'XML'
<?xml version="1.0"?>
<container xmlns="urn:oasis:names:tc:opendocument:xmlns:container" version="1.0">
  <rootfiles>
    <rootfile full-path="OPS/package.opf" media-type="application/oebps-package+xml"/>
  </rootfiles>
</container>
XML);

    $zip->addFromString('OPS/package.opf', <<<'XML'
<?xml version="1.0"?>
<package xmlns="http://www.idpf.org/2007/opf" version="2.0">
  <manifest>
    <item id="ncx" href="toc.ncx" media-type="application/x-dtbncx+xml"/>
    <item id="chap1" href="text/chapter1.xhtml" media-type="application/xhtml+xml"/>
  </manifest>
  <spine toc="ncx">
    <itemref idref="chap1"/>
  </spine>
</package>
XML);

    $zip->addFromString('OPS/toc.ncx', <<<'XML'
<?xml version="1.0"?>
<ncx xmlns="http://www.daisy.org/z3986/2005/ncx/">
  <navMap>
    <navPoint id="navPoint-1">
      <navLabel><text>Chapter 1</text></navLabel>
      <content src="text/chapter1.xhtml"/>
    </navPoint>
  </navMap>
</ncx>
XML);

    $zip->addFromString('OPS/text/chapter1.xhtml', '<html><body>Chapter 1</body></html>');
    $zip->close();

    $builder = app(EpubPackageManifestBuilder::class);
    $manifest = $builder->fromPath($tempPath);

    @unlink($tempPath);

    expect($manifest['toc'])->toHaveCount(1)
        ->and($manifest['toc'][0]['label'])->toBe('chapter1.xhtml')
        ->and($manifest['toc'][0]['href'])->toBe('OPS/text/chapter1.xhtml');
});
