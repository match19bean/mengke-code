@php
    use App\Enums\ProductTypeEnum;

    $record = $getRecord();
    $type = $record->type;
    $statusLabel = '';
    $subLabel = null;
    $link = null;
    $colorClass = 'text-gray-500';
    $epubValidationResultLabel = null;
    $epubValidationResultColorClass = 'text-gray-500';
    $epubValidationFinishedAt = null;

    $formatBytes = function (?int $bytes): string {
        if (! $bytes || $bytes <= 0) {
            return '未知';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = (float) $bytes;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return number_format($size, 2) . ' ' . $units[$unitIndex];
    };

    $buildCountLabel = function ($course): ?string {
        if (! $course) {
            return null;
        }

        $parts = [];
        if ($course->chapters_count !== null) {
            $parts[] = '章節: ' . $course->chapters_count;
        }
        if ($course->units_count !== null) {
            $parts[] = '單元: ' . $course->units_count;
        }

        return count($parts) > 0 ? implode(' / ', $parts) : null;
    };

    if (in_array($type, [ProductTypeEnum::EPUB_FLOATING, ProductTypeEnum::EPUB_FIXED], true)) {
        $ebook = $record->ebook;

        $validationStatus = (string) ($ebook?->validation_status ?? 'not_checked');
        if ($validationStatus === '') {
            $validationStatus = 'not_checked';
        }

        $epubValidationResultLabel = match ($validationStatus) {
            'running' => '檢核中',
            'passed' => '通過',
            'failed', 'error' => '不通過',
            default => '未檢核',
        };
        $epubValidationResultColorClass = match ($validationStatus) {
            'passed' => 'text-green-600',
            'failed', 'error' => 'text-red-600',
            'running' => 'text-amber-600',
            default => 'text-gray-500',
        };

        $epubValidationFinishedAt = $ebook?->validation_finished_at?->format('Y-m-d H:i') ?? '-';

        if (! $ebook) {
            $statusLabel = '待上傳';
            $colorClass = 'text-red-500';
        } else {
            $statusLabel = empty($ebook->location) ? '待快取' : '快取完成';
            $colorClass = empty($ebook->location) ? 'text-orange-500' : 'text-blue-500';
            $subLabel = '檔案大小：' . $formatBytes($ebook->epub_file_size_bytes);
            $link = route('epub-reader.reader', ['ebookableId' => $record->id]);
        }
    } elseif ($type === ProductTypeEnum::AUDIO_BOOK) {
        $statusLabel = $record->audio_book ? '已建立內容' : '未建立內容';
        $colorClass = $record->audio_book ? 'text-blue-500' : 'text-red-500';
        $subLabel = $buildCountLabel($record->audio_book);
    } elseif ($type === ProductTypeEnum::COURSE) {
        $statusLabel = $record->course ? '已建立內容' : '未建立內容';
        $colorClass = $record->course ? 'text-blue-500' : 'text-red-500';
        $subLabel = $buildCountLabel($record->course);
    } elseif ($type === ProductTypeEnum::POINT) {
        $statusLabel = '無檔案';
        $colorClass = 'text-gray-400';
    } else {
        $statusLabel = '無檔案';
        $colorClass = 'text-gray-400';
    }
@endphp
<div class="min-w-[140px] w-full px-2 text-center text-sm leading-5">
    <div class="flex min-h-[72px] w-full flex-col items-center justify-center gap-0.5">
        <div class="font-medium {{ $colorClass }}">
        @if($link)
            <a href="{{ $link }}" target="_blank" class="underline">{{ $statusLabel }}</a>
        @else
            <span>{{ $statusLabel }}</span>
        @endif
        </div>
        @if($subLabel)
            <div class="text-xs text-gray-500">{{ $subLabel }}</div>
        @endif
        @if($epubValidationResultLabel)
            <div class="text-xs {{ $epubValidationResultColorClass }}">檢核結果：{{ $epubValidationResultLabel }}</div>
            <div class="text-xs text-gray-500">檢核時間：{{ $epubValidationFinishedAt }}</div>
        @endif
    </div>
</div>
