<?php

namespace App\Filament\Resources\SerialChapters\RelationManagers;

use App\Enums\SerialTypeEnum;
use App\Models\Serial;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Enums\SerialChapterTypeEnum;
use App\Filament\Resources\SerialUnits\Pages\CreateSerialUnits;
use App\Filament\Resources\SerialUnits\Pages\EditSerialUnits;
use App\Models\SerialChapter;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Alignment;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use stdClass;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('type')->default(SerialChapterTypeEnum::UNIT),
                Hidden::make('serial_id')->default('serial.id'),
                TextInput::make('title')
                    ->label(__('cruds.serial.fields.unit_name'))
                    ->maxLength(255)
                    ->required()
                    ->live(),
                TextInput::make('price')
                    ->label(__('cruds.serial.fields.price'))
                    ->hint('免費觀看可設定售價為０')
                    ->hintColor('primary')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->live(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var Builder<SerialChapter> $query */
                $query = $this->getRelationship()->getQuery();

                return $query->latest();
            })
            ->heading(__('cruds.serial.tabs.chapters'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('index')
                    ->label(trans('cruds.serial.fields.unit_index'))
                    ->alignment(Alignment::Center)
                    ->state(
                        static function (HasTable $livewire, stdClass $rowLoop): string {
                            $total = $livewire->getAllTableRecordsCount(); // 總筆數（已套用過濾器）
                            $perPage = (int) $livewire->getTableRecordsPerPage();
                            $page = max(1, (int) $livewire->getTablePage());
                            $current = $rowLoop->iteration + ($perPage * ($page - 1));

                            return (string) ($total - $current + 1); // 倒數編號
                        }
                    ),
                TextColumn::make('title')
                    ->label(trans('cruds.serial.fields.unit_name'))
                    ->alignment(Alignment::Center)
                    ->url(function (SerialChapter $record): string {
                        $record->loadMissing(['serial']);

                        $serial = $record->serial;

                        if (! $serial) {
                            return '#';
                        }

                        if ($serial->type === SerialTypeEnum::SECTION) {
                            return route('platform.sections.showUnit', ['sectionUlid' => $serial->ulid, 'unitId' => $record->id]);
                        }

                        return route('platform.serials.showUnit', ['serialUlid' => $serial->ulid, 'unitId' => $record->id]);

                    })->openUrlInNewTab(),
                TextColumn::make('price')
                    ->label(trans('cruds.serial.fields.price'))
                    ->alignment(Alignment::Center),
                TextColumn::make('post.active')
                    ->label(__('cruds.serial.fields.status'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),

            ])->reorderable('sort') // 讓使用者可以拖曳排序
            ->filters([
                //
            ])
            ->headerActions([
                //                Tables\Actions\CreateAction::make()->label(__('cruds.serial.add_unit')),
                Action::make('createUnit')
                    ->label(__('cruds.serial.add_unit'))
                    ->url(function () {
                        /** @var SerialChapter $chapter */
                        $chapter = $this->ownerRecord;

                        $serialId = $chapter->serial?->id;
                        $chapterId = $chapter->id;

                        if (! $serialId || ! $chapterId) {
                            return null;
                        }

                        return CreateSerialUnits::getUrl([
                            'serial_id'  => $serialId,
                            'chapter_id' => $chapterId,
                        ]);
                    }),
            ])
            ->recordActions([
                Action::make('editUnit')
                    ->label(__('global.edit'))
                    ->icon('heroicon-m-pencil-square')
                    ->url(function (Model $record) {
                        /** @var SerialChapter $chapter */
                        $chapter = $this->ownerRecord;

                        $serialId = $chapter->serial?->id;
                        $chapterId = $chapter->id;


                        if (! $serialId || ! $chapterId) {
                            return null;
                        }

                        return EditSerialUnits::getUrl([
                            'record'     => $record->getKey(),
                            'serial_id'  => $serialId,
                            'chapter_id' => $chapterId,
                        ]);
                    }),
                //                Tables\Actions\EditAction::make(),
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
