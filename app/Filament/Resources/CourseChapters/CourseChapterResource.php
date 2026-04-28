<?php

namespace App\Filament\Resources\CourseChapters;

use App\Filament\Resources\CourseChapters\Pages\EditCourseChapter;
use App\Filament\Resources\CourseChapters\Pages\ListCourseChapters;
use App\Filament\Resources\CourseChapters\RelationManagers\UnitsRelationManager;
use App\Models\CourseChapter;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CourseChapterResource extends Resource
{
    protected static ?string $model = CourseChapter::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return '課程章節';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('chapter_title')
                ->label('章節名稱')
                ->required()
                ->maxLength(255),
            TextInput::make('sort_order')
                ->label('排序')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('course.title')
                    ->label('課程')
                    ->searchable(),
                TextColumn::make('chapter_title')
                    ->label('章節名稱')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('排序')
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            UnitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseChapters::route('/'),
            'edit'  => EditCourseChapter::route('/{record}/edit'),
        ];
    }
}
