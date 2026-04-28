<?php

namespace App\Filament\Resources\CourseChapters\RelationManagers;

use App\Models\CourseChapter;
use App\Models\CourseUnit;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = '單元';

    public function form(Schema $schema): Schema
    {
        /** @var CourseChapter $chapter */
        $chapter = $this->getOwnerRecord();

        return $schema->components([
            Hidden::make('course_id')
                ->default($chapter->course_id),
            TextInput::make('title')
                ->label('單元名稱')
                ->required()
                ->maxLength(255),
            TextInput::make('video_url')
                ->label('影片網址')
                ->url()
                ->maxLength(255),
            Toggle::make('is_free')
                ->label('免費單元')
                ->inline(false)
                ->default(false),
            TextInput::make('sort_order')
                ->label('排序')
                ->numeric()
                ->minValue(1)
                ->default(fn (): int => (int) CourseUnit::query()
                    ->where('course_chapter_id', $chapter->id)
                    ->max('sort_order') + 1)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('單元名稱')
                    ->searchable(),
                TextColumn::make('video_url')
                    ->label('影片網址')
                    ->copyable()
                    ->limit(40),
                IconColumn::make('is_free')
                    ->label('免費')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('排序')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('新增單元')
                    ->modalHeading('新增單元')
                    ->modalSubmitActionLabel('建立單元'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('編輯單元'),
                DeleteAction::make(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }
}
