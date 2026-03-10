<?php

namespace App\Filament\Resources\SerialChapters\Pages;

use App\Filament\Resources\SerialChapters\RelationManagers\UnitsRelationManager;
use App\Filament\Resources\SerialChapters\SerialChapterResource;
use App\Filament\Resources\Serials\Pages\ListSerials;
use App\Filament\Resources\Serials\Pages\ViewSerial;
use App\Models\SerialChapter;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

/**
 * @property SerialChapter $record
 */
class ViewSerialChapter extends ViewRecord
{
    protected static string $resource = SerialChapterResource::class;

    public function getBreadcrumbs(): array
    {
        /** @var SerialChapter $record */
        $record = $this->getRecord();
        $serial = $record->serial;

        if (! $serial) {
            return [
                ListSerials::getUrl() => trans('cruds.serial.title'),
                null                  => trans('cruds.serial.fields.unit').'列表',
            ];
        }

        return [
            ListSerials::getUrl()                         => trans('cruds.serial.title'),
            ViewSerial::getUrl(['record' => $serial->id]) => trans('cruds.serial.chapters.title').'列表',
            null                                          => trans('cruds.serial.fields.unit').'列表',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            //            Actions\EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextEntry::make('serial.name')
                    ->label(trans('cruds.serial.title')),
                TextEntry::make('title')
                    ->label(trans('cruds.serial.fields.chapter_name')),
            ]);
    }

    public function getRelationManagers(): array
    {
        return [
            UnitsRelationManager::class,
        ];
    }
}
