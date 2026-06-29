<?php

namespace App\Filament\Resources\UserStudents\RelationManagers;

use App\Enums\StudentTeacherRoleEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class TeacherBindingsRelationManager extends RelationManager
{
    protected static string $relationship = 'teacherBindings';

    protected static ?string $title = '學習團隊綁定';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('role')
                ->label('角色')
                ->options(StudentTeacherRoleEnum::labelArray())
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('user_student_id', $this->getOwnerRecord()->id),
                )
                ->required(),
            Select::make('user_teacher_id')
                ->label('對應老師')
                ->relationship('teacher', 'display_name')
                ->required()
                ->searchable()
                ->preload(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('role')
                    ->label('角色')
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? '-'),
                TextColumn::make('teacher.display_name')
                    ->label('老師')
                    ->searchable(),
                TextColumn::make('updated_at')
                    ->label('更新時間')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('新增綁定')
                    ->modalHeading('新增學習團隊綁定')
                    ->modalSubmitActionLabel('建立綁定'),
            ])
            ->recordActions([
                EditAction::make()->label('編輯'),
                DeleteAction::make()->label('刪除'),
            ]);
    }
}
