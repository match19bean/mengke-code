<?php

namespace App\Filament\Components;

use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

abstract class ChapterTable extends Table implements HasTable
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('cruds.course.fields.chapter_name')),
                TextColumn::make('units_count')
                    ->label(__('cruds.course.fields.unit_count')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
