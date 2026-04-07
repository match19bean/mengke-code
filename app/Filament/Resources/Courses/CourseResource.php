<?php

namespace App\Filament\Resources\Courses;

use App\Enums\CourseCategoryEnum;
use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\CoursePrimaryTagEnum;
use App\Enums\CourseScheduleDayEnum;
use App\Enums\CourseStatusEnum;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\Course;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string | \UnitEnum | null $navigationGroup = '課程管理';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return '課程';
    }

    public static function getNavigationLabel(): string
    {
        return '課程管理';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('課程名稱')
                ->required()
                ->maxLength(255),
            TextInput::make('subtitle')
                ->label('副標題')
                ->maxLength(255),
            TextInput::make('meeting_url')
                ->label('課程連結')
                ->url()
                ->maxLength(255),
            FileUpload::make('cover_image')
                ->label('課程封面')
                ->directory('courses/covers')
                ->image()
                ->imageEditor()
                ->disk('public'),
            Select::make('language')
                ->label('語言別')
                ->options(CourseLanguageEnum::labelArray())
                ->searchable(),
            Select::make('category')
                ->label('課程類別')
                ->options(CourseCategoryEnum::labelArray())
                ->searchable(),
            Select::make('difficulty')
                ->label('適合程度')
                ->options(CourseDifficultyEnum::labelArray()),
            Select::make('user_teacher_id')
                ->label('課程負責人')
                ->relationship('teacher', 'display_name')
                ->searchable()
                ->preload(),
            Select::make('students')
                ->label('課程學員')
                ->relationship('students', 'display_name')
                ->multiple()
                ->searchable()
                ->preload(),
            CheckboxList::make('primary_tags')
                ->label('主題標籤')
                ->options(CoursePrimaryTagEnum::labelArray())
                ->columns(3),
            CheckboxList::make('schedule_days')
                ->label('開課日期')
                ->options(CourseScheduleDayEnum::labelArray())
                ->columns(4),
            TextInput::make('schedule_text')
                ->label('上課時段')
                ->placeholder('例如：每週三 上午10:00 - 12:30')
                ->maxLength(255),
            TextInput::make('max_students')
                ->label('專屬學員上限')
                ->numeric()
                ->minValue(1),
            Toggle::make('is_limited_time')
                ->label('有截止限制')
                ->inline(false),
            DateTimePicker::make('limited_until')
                ->label('截止時間')
                ->visible(fn (Get $get): bool => (bool) $get('is_limited_time')),
            Toggle::make('allow_repeat_enrollment')
                ->label('一次上多堂課')
                ->inline(false),
            TextInput::make('repeat_enrollment_limit')
                ->label('可重複報名上限')
                ->numeric()
                ->minValue(1)
                ->visible(fn (Get $get): bool => (bool) $get('allow_repeat_enrollment')),
            Toggle::make('requires_homework_review')
                ->label('需要有回放機制')
                ->inline(false),
            Textarea::make('goal')
                ->label('課程目標')
                ->rows(5)
                ->columnSpanFull(),
            Repeater::make('outline')
                ->label('課程規劃')
                ->schema([
                    TextInput::make('topic')
                        ->label('主題名稱')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('material_url')
                        ->label('教材連結')
                        ->url()
                        ->maxLength(255),
                ])
                ->collapsed()
                ->defaultItems(1)
                ->columnSpanFull(),
            Select::make('status')
                ->label('課程狀態')
                ->required()
                ->default(CourseStatusEnum::Draft->value)
                ->options(CourseStatusEnum::labelArray()),
            DateTimePicker::make('published_at')
                ->label('上架時間')
                ->visible(fn (Get $get): bool => $get('status') === CourseStatusEnum::Published->value),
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
                    ->label('課程名稱')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('teacher.display_name')
                    ->label('課程負責人')
                    ->searchable(),
                TextColumn::make('language')
                    ->label('語言別')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-')
                    ->badge(),
                TextColumn::make('category')
                    ->label('課程類別')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-')
                    ->badge(),
                TextColumn::make('status')
                    ->label('狀態')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-')
                    ->badge()
                    ->color(fn ($state): string => match ($state?->value ?? $state) {
                        CourseStatusEnum::Published->value => 'success',
                        CourseStatusEnum::Archived->value => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('max_students')
                    ->label('學員上限'),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options(CourseStatusEnum::labelArray()),
                SelectFilter::make('language')
                    ->label('語言別')
                    ->options(CourseLanguageEnum::labelArray()),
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
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Course>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['teacher', 'students']);
    }
}
