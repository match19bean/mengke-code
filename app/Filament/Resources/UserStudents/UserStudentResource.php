<?php

namespace App\Filament\Resources\UserStudents;

use App\Enums\CourseDifficultyEnum;
use App\Enums\CourseLanguageEnum;
use App\Enums\StudentGenderEnum;
use App\Filament\Resources\UserStudents\Pages\CreateUserStudent;
use App\Filament\Resources\UserStudents\Pages\EditUserStudent;
use App\Filament\Resources\UserStudents\Pages\ListUserStudents;
use App\Models\CourseBundle;
use App\Models\UserStudent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserStudentResource extends Resource
{
    protected static ?string $model = UserStudent::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static string | \UnitEnum | null $navigationGroup = '課程管理';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return '學員';
    }

    public static function getNavigationLabel(): string
    {
        return '學員管理';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('基本資料')
                ->schema([
                    Select::make('user_id')
                        ->label('綁定會員帳號')
                        ->relationship('user', 'name')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->searchable()
                        ->preload(),
                    TextInput::make('student_no')
                        ->label('學號')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('display_name')
                        ->label('學員名稱')
                        ->required()
                        ->maxLength(255),
                    Select::make('gender')
                        ->label('生理性別')
                        ->required()
                        ->default(StudentGenderEnum::Unset->value)
                        ->options(StudentGenderEnum::labelArray()),
                    DatePicker::make('birthday')
                        ->label('出生年月日'),
                    TextInput::make('city')
                        ->label('居住城市')
                        ->maxLength(255),
                    TextInput::make('district')
                        ->label('居住區域')
                        ->maxLength(255),
                    TextInput::make('address')
                        ->label('地址')
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('phone')
                        ->label('手機')
                        ->maxLength(255),
                    TextInput::make('occupation')
                        ->label('職業別')
                        ->maxLength(255),
                    Toggle::make('active')
                        ->label('啟用')
                        ->inline(false)
                        ->default(true),
                ])
                ->columns(3),
            Section::make('學習資料')
                ->schema([
                    TextInput::make('highest_education')
                        ->label('最高學歷')
                        ->maxLength(255),
                    TextInput::make('school_name')
                        ->label('就讀學校')
                        ->maxLength(255),
                    TextInput::make('major')
                        ->label('就讀科系')
                        ->maxLength(255),
                    Select::make('target_language')
                        ->label('學習語言')
                        ->options(CourseLanguageEnum::labelArray())
                        ->searchable(),
                    Select::make('current_level')
                        ->label('目前程度')
                        ->options(CourseDifficultyEnum::labelArray()),
                    Select::make('goal_level')
                        ->label('目標程度')
                        ->options(CourseDifficultyEnum::labelArray()),
                ])
                ->columns(3),
            Section::make('關聯設定')
                ->schema([
                    Select::make('advisor_teacher_id')
                        ->label('規劃師 / 導師')
                        ->relationship('advisorTeacher', 'display_name')
                        ->searchable()
                        ->preload(),
                    Select::make('courses')
                        ->label('已報名課程')
                        ->relationship('courses', 'title')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->columnSpanFull(),
                    Select::make('course_bundle_ids')
                        ->label('課程包（拆包成單課）')
                        ->options(fn (): array => CourseBundle::query()
                            ->where('is_active', true)
                            ->orderBy('title')
                            ->pluck('title', 'id')
                            ->all())
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->helperText('僅用於快速選課，儲存後會拆成單課綁定，不會保留課程包關聯。')
                        ->dehydrated(false)
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label('規劃標籤備註')
                        ->rows(4)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_no')
                    ->label('學號')
                    ->searchable(),
                TextColumn::make('display_name')
                    ->label('學員名稱')
                    ->searchable(),
                TextColumn::make('gender')
                    ->label('性別')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('target_language')
                    ->label('學習語言')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('current_level')
                    ->label('目前程度')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('goal_level')
                    ->label('目標程度')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('advisorTeacher.display_name')
                    ->label('規劃師 / 導師')
                    ->searchable(),
                IconColumn::make('active')
                    ->label('啟用')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('gender')
                    ->label('性別')
                    ->options(StudentGenderEnum::labelArray()),
                SelectFilter::make('target_language')
                    ->label('學習語言')
                    ->options(CourseLanguageEnum::labelArray()),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
            'index'  => ListUserStudents::route('/'),
            'create' => CreateUserStudent::route('/create'),
            'edit'   => EditUserStudent::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<UserStudent>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['advisorTeacher', 'courses']);
    }
}
