<?php

namespace App\Filament\Resources\Serials\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Enums\SerialChapterTypeEnum;
use App\Filament\Resources\SerialChapters\Pages\ViewSerialChapter;
use App\Models\Serial;
use App\Models\SerialChapter;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use stdClass;

class SerialChapterRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    protected static function getModelLabel(): ?string
    {
        return trans('cruds.serial.chapters.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('cruds.serial.fields.chapter_name'))
                    ->maxLength(255)
                    ->required()
                    ->columnSpanFull()
                    ->live(),
                Hidden::make('unit_count')->default(0),
                Hidden::make('sort')
                    ->default(
                        function ($get) {
                            /** @var Serial $serial */
                            $serial = $this->ownerRecord;

                            $maxSort = SerialChapter::where('serial_id', $serial->id)
                                ->where('type', SerialChapterTypeEnum::CHAPTER)
                                ->max('sort');

                            return ($maxSort ?? 0) + 1;
                        }
                    ),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<SerialChapter> $query */
                $query = $this->getRelationship()->getQuery();

                return $query->with('units')->oldest();
            })
            ->heading(__('cruds.serial.tabs.chapters'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('index')
                    ->label(trans('cruds.serial.fields.chapter_index'))
                    ->alignment(Alignment::Center)
                    ->state(
                        static function (HasTable $livewire, stdClass $rowLoop): string {
                            return (string) (
                                $rowLoop->iteration +
                                ((int) $livewire->getTableRecordsPerPage() * ((int) $livewire->getTablePage() - 1))
                            );
                        }
                    ),

                TextColumn::make('title')
                    ->label(trans('cruds.serial.fields.chapter_name'))
                    ->alignment(Alignment::Center),
                TextColumn::make('units_count')
                    ->label(trans('cruds.serial.fields.unit_count'))
                    ->color('primary')
                    ->url(function (SerialChapter $record) {
                        return ViewSerialChapter::getUrl(['record' => $record->id]);
                    })
                    ->alignment(Alignment::Center)
                    ->getStateUsing(fn ($record) => $record->units()->count()),

            ])->reorderable('sort') // 讓使用者可以拖曳排序
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()->label(__('cruds.serial.add_chapter')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
