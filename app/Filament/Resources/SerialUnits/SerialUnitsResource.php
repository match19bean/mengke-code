<?php

namespace App\Filament\Resources\SerialUnits;

use App\Filament\Resources\SerialUnits\Pages\CreateSerialUnits;
use App\Filament\Resources\SerialUnits\Pages\EditSerialUnits;
use App\Filament\Resources\SerialChapters\Pages\ListSerialChapters;
use App\Models\SerialChapter;
use Filament\Resources\Resource;

class SerialUnitsResource extends Resource
{
    protected static ?string $model = SerialChapter::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getModelLabel(): string
    {
        return trans('cruds.serial.post');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListSerialChapters::route('/'),
            'create' => CreateSerialUnits::route('/create'),
            'edit'   => EditSerialUnits::route('/{record}/edit'),
        ];
    }
}
