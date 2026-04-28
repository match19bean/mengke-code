<?php

namespace App\Filament\Resources\CourseBundles;

use App\Filament\Resources\CourseBundles\Pages\CreateCourseBundle;
use App\Filament\Resources\CourseBundles\Pages\EditCourseBundle;
use App\Filament\Resources\CourseBundles\Pages\ListCourseBundles;
use App\Models\CourseBundle;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseBundleResource extends Resource
{
    protected static ?string $model = CourseBundle::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static string | \UnitEnum | null $navigationGroup = '課程管理';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return '課程包';
    }

    public static function getNavigationLabel(): string
    {
        return '課程包管理';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('課程包名稱')
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label('說明')
                ->rows(5)
                ->columnSpanFull(),
            FileUpload::make('cover_image')
                ->label('課程包封面')
                ->directory('course-bundles/covers')
                ->image()
                ->imageEditor()
                ->disk('public'),
            Toggle::make('is_active')
                ->label('啟用')
                ->inline(false)
                ->default(true),
            Select::make('courses')
                ->label('包含課程')
                ->relationship('courses', 'title')
                ->multiple()
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('課程包名稱')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('courses_count')
                    ->label('課程數量')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('啟用')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListCourseBundles::route('/'),
            'create' => CreateCourseBundle::route('/create'),
            'edit'   => EditCourseBundle::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<CourseBundle>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('courses');
    }
}
