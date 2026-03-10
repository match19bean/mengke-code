<?php

namespace App\Filament\Resources\Teachers;

use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\Teachers\Pages\CreateTeacher;
use App\Filament\Resources\Teachers\Pages\EditTeacher;
use App\Filament\Resources\Teachers\Pages\ListTeachers;
use App\Models\Teacher;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeacherResource extends Resource
{
    protected static ?string $model = Teacher::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-user-voice-fill';
    protected static string | \UnitEnum | null $navigationGroup = '課程管理';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Teacher');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.teacher.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
        $companyId = $user?->company_id;

        return $schema
            ->components([
                Select::make('company_id')
                    ->label(trans('cruds.company.title'))
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->visible($isPlatformStaff)
                    ->default($companyId)
                    ->preload()
                    ->live(),
                TextInput::make('name')
                    ->label(__('cruds.teacher.fields.name'))
                    ->hint(trans('cruds.teacher.fields.name_hint'))
                    ->hintColor('primary')
                    ->required()
                    ->maxLength(20),
                TextInput::make('nickname')
                    ->label(__('cruds.teacher.fields.nickname'))
                    ->hint(trans('cruds.teacher.fields.nickname_hint'))
                    ->hintColor('primary')
                    ->maxLength(20),
                TextInput::make('title')
                    ->label(__('cruds.teacher.fields.title'))
                    ->hint(trans('cruds.teacher.fields.title_hint'))
                    ->hintColor('primary')
                    ->maxLength(20),
                SpatieMediaLibraryFileUpload::make('img')
                    ->label(trans('cruds.teacher.fields.avatar'))
                    ->hint(trans('cruds.teacher.fields.avatar_hint'))
                    ->hintColor('primary')
                    ->required()
                    ->columnSpan(1)
                    ->collection('avatars')
                    ->acceptedFileTypes(['image/*'])
                    ->customProperties(['capture' => 'environment']),
                SimpleRichEditor::make('profile')
                    ->label(__('cruds.teacher.fields.profile'))
                    ->json()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('avatar')
                    ->label(trans('cruds.teacher.fields.avatar'))
                    ->getStateUsing(function ($record) {
                        $url = $record->getFirstMediaUrl('avatars');
                        $imageUrl = !empty($url) ? $url : '/assets/img/celebrities/blank.png';
                        return  "<img src='{$imageUrl}' class='rounded-full border-gray-300 shadow-md w-12 h-12' alt='Avatar'>";
                    })->alignCenter()->html(),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($isSuperAdmin)
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('cruds.teacher.fields.name'))
                    ->searchable(),
                TextColumn::make('nickname')
                    ->label(__('cruds.teacher.fields.nickname'))
                    ->searchable(),
                TextColumn::make('title')
                    ->label(__('cruds.teacher.fields.title'))
                    ->searchable(),
                IconColumn::make('active')
                    ->label(__('cruds.teacher.fields.active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('global.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('cruds.teacher.fields.updated_by'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListTeachers::route('/'),
            'create' => CreateTeacher::route('/create'),
            'edit'   => EditTeacher::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Teacher>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Teacher> $builder */
        $builder = parent::getEloquentQuery();
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);

        $user = auth()->user();

        if (! $user) {
            return $builder->whereRaw('1 = 0');
        }

        if (! $user->is_platform_staff) {
            $builder->where('company_id', $user->company_id);
        }

        return $builder;
    }
}
