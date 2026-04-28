<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\CourseChapters\CourseChapterResource;
use App\Models\CourseChapter;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChaptersRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    protected static ?string $title = '章節';

    public function form(Schema $schema): Schema
    {
        /** @var Course $course */
        $course = $this->getOwnerRecord();

        return $schema->components([
            TextInput::make('chapter_title')
                ->label('章節名稱')
                ->required()
                ->maxLength(255),
            TextInput::make('sort_order')
                ->label('排序')
                ->numeric()
                ->default(fn (): int => (int) CourseChapter::query()
                    ->where('course_id', $course->id)
                    ->max('sort_order') + 1)
                ->minValue(1)
                ->required(),
            Repeater::make('units')
                ->label('單元')
                ->relationship('units')
                ->orderColumn('sort_order')
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->schema([
                    Hidden::make('course_id')
                        ->default($course->id),
                    TextInput::make('title')
                        ->label('單元名稱')
                        ->required()
                        ->live()
                        ->maxLength(255),
                    TextInput::make('video_url')
                        ->label('影片網址')
                        ->url()
                        ->maxLength(255),
                    Toggle::make('is_free')
                        ->label('免費單元')
                        ->inline(false)
                        ->default(false),
                    Hidden::make('sort_order'),
                ])
                ->defaultItems(0)
                ->reorderable()
                ->collapsed()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('chapter_title')
                    ->label('章節名稱')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('排序')
                    ->sortable(),
                TextColumn::make('units_count')
                    ->label('單元數')
                    ->counts('units')
                    ->badge(),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('新增章節')
                    ->modalHeading('新增章節')
                    ->modalSubmitActionLabel('建立章節'),
            ])
            ->recordActions([
                Action::make('manageUnits')
                    ->label('管理單元')
                    ->url(fn (CourseChapter $record): string => CourseChapterResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make()
                    ->label('刪除章節'),
            ])
            ->defaultSort('sort_order');
    }
}
