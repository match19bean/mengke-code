<?php

use CptwAndYunwu\EpubReader\Contracts\EbookableContract;
use CptwAndYunwu\EpubReader\Models\Ebook;
use CptwAndYunwu\EpubReader\Services\EbookRecordService;

function makeRecordTestEbookable(int|string $id): EbookableContract
{
    return new class ($id) implements EbookableContract {
        public function __construct(private int|string $id)
        {
        }

        public function getEbookId(): int|string
        {
            return $this->id;
        }

        public function getEbookEisbn(): string
        {
            return 'EISBN-RECORD-TEST';
        }

        public function getEbookTitle(): string
        {
            return 'Record Test';
        }

        public function getEbookStoragePath(): string
        {
            return 'publisher/record-test';
        }

        public function getEbookPreviewRatio(): float
        {
            return 0.2;
        }

        public function getEbookStyle(): string
        {
            return 'horizontal';
        }
    };
}

it('returns unsaved model for firstOrNew when record does not exist', function (): void {
    $service = new EbookRecordService();
    $ebookable = makeRecordTestEbookable(1001);

    $record = $service->firstOrNew($ebookable);

    expect($record->exists)->toBeFalse()
        ->and($record->ebookable_id)->toBe('1001')
        ->and($record->ebookable_type)->toBe($ebookable::class);
});

it('upserts cache record and updates existing values', function (): void {
    $service = new EbookRecordService();
    $ebookable = makeRecordTestEbookable(1002);

    $created = $service->upsertCache($ebookable, 123, '{"a":1}');

    expect($created->total_pages)->toBe(123)
        ->and($created->location)->toBe('{"a":1}');

    $updated = $service->upsertCache($ebookable, 456, '{"b":2}');

    expect($updated->id)->toBe($created->id)
        ->and($updated->total_pages)->toBe(456)
        ->and($updated->location)->toBe('{"b":2}');
});

it('upserts file size while preserving existing cache fields', function (): void {
    $service = new EbookRecordService();
    $ebookable = makeRecordTestEbookable(1003);

    $service->upsertCache($ebookable, 88, '{"loc":"x"}');
    $service->upsertFileSize($ebookable, 2048);

    $record = Ebook::query()
        ->where('ebookable_type', $ebookable::class)
        ->where('ebookable_id', '1003')
        ->first();

    expect($record)->not()->toBeNull()
        ->and($record?->epub_file_size_bytes)->toBe(2048)
        ->and($record?->total_pages)->toBe(88)
        ->and($record?->location)->toBe('{"loc":"x"}');
});

it('decodes location json safely', function (): void {
    $service = new EbookRecordService();

    expect($service->decodeLocation('{"chapter":1}'))->toBe(['chapter' => 1])
        ->and($service->decodeLocation(''))->toBeNull()
        ->and($service->decodeLocation('invalid-json'))->toBeNull();
});
