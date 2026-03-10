<?php

namespace App\Filament\Resources\SerialChapters;

use App\Filament\Resources\SerialChapters\Pages\ListSerialChapters;
use App\Filament\Resources\SerialChapters\Pages\CreateSerialChapter;
use App\Filament\Resources\SerialChapters\Pages\EditSerialChapter;
use App\Filament\Resources\SerialChapters\Pages\ViewSerialChapter;
use App\Models\SerialChapter;
use Filament\Resources\Resource;

class SerialChapterResource extends Resource
{
    protected static ?string $model = SerialChapter::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getModelLabel(): string
    {
        return trans('cruds.serial.title');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListSerialChapters::route('/'),
            'create' => CreateSerialChapter::route('/create'),
            'edit'   => EditSerialChapter::route('/{record}/edit'),
            'view'   => ViewSerialChapter::route('/{record}'),
        ];
    }
}
