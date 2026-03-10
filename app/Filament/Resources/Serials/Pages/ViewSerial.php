<?php

namespace App\Filament\Resources\Serials\Pages;

use App\Filament\Resources\Serials\RelationManagers\SerialChapterRelationManager;
use App\Filament\Resources\Serials\SerialResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

class ViewSerial extends ViewRecord
{
    protected static string $resource = SerialResource::class;

    public function getBreadcrumbs(): array
    {
        return [
            ListSerials::getUrl() => trans('cruds.serial.title'),
            null                  => trans('cruds.serial.chapters.title') . '列表',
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
                TextEntry::make('name')
                    ->label(trans('cruds.serial.fields.name')),
                TextEntry::make('title')
                    ->label(trans('cruds.serial.fields.title'))
            ]);
    }

    public function getRelationManagers(): array
    {
        return [
            SerialChapterRelationManager::class,
        ];
    }
}
