<?php

namespace App\Filament\Resources\CourseCategories;

use App\Filament\Resources\CourseCategories\Pages\CreateCourseCategory;
use App\Filament\Resources\CourseCategories\Pages\EditCourseCategory;
use App\Filament\Resources\CourseCategories\Pages\ListCourseCategories;
use App\Models\CourseCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseCategoryResource extends Resource
{
    protected static ?string $model = CourseCategory::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = '課程管理';
    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return ($user->is_super_admin || $user->is_platform_admin)
            && $user->can('ViewAny:Course');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.courseCategory.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make([
                    'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                    'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                ])->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(20)
                        ->label(trans('cruds.newsCategory.fields.name')),
                    TextInput::make('sort')
                        ->required()
                        ->label(trans('global.sort'))
                        ->default(function () {
                            return CourseCategory::max('sort') + 1;
                        }),
                ]),
                Toggle::make('active')
                    ->required()
                    ->default(true)
                    ->label(trans('global.active'))
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $canUpdateCourse = (bool) ($user?->can('Update:Course'));
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('cruds.courseCategory.fields.name'))
                    ->searchable(),
                ToggleColumn::make('active')
                    ->label(trans('cruds.courseCategory.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateCourse),
                TextColumn::make('createdUser.name')
                    ->label(trans('global.created_by'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(trans('global.created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedUser.name')
                    ->label(trans('global.updated_by'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(trans('global.updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('sort')
                    ->label(trans('global.sort'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->reorderable('sort')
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
            'index'  => ListCourseCategories::route('/'),
            'create' => CreateCourseCategory::route('/create'),
            'edit'   => EditCourseCategory::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<CourseCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<CourseCategory> $query */
        $query = parent::getEloquentQuery();

        return $query;
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
