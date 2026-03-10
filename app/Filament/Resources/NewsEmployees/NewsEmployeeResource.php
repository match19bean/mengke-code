<?php

namespace App\Filament\Resources\NewsEmployees;

use App\Enums\ActiveEnum;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\NewsEmployees\Pages\CreateNewsEmployee;
use App\Filament\Resources\NewsEmployees\Pages\EditNewsEmployee;
use App\Filament\Resources\NewsEmployees\Pages\ListNewsEmployee;
use App\Models\News;
use App\Models\NewsCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsEmployeeResource extends Resource
{
    protected static ?string $model = News::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 2;

    protected static string $categoryName = '團隊成員';

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return !$user->is_super_admin
            && $user->company?->slug === 'jenny-lei'
            && $user->can('ViewAny:News');
    }

    public static function getModelLabel(): string
    {
        return self::$categoryName;
    }

    public static function getNavigationLabel(): string
    {
        return self::$categoryName;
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
                Hidden::make('news_category_id')
                    ->required()
                    ->default(function (Get $get) {
                        $category = NewsCategory::where('company_id', $get('company_id'))
                            ->where('name', self::$categoryName)
                            ->first('id');

                        return $category?->id;
                    }),
                TextInput::make('title')
                    ->label(trans('cruds.news.fields.title'))
                    ->required()
                    ->hint(__('cruds.news.fields.title_helper'))
                    ->hintColor('primary')
                    ->columnSpan(2)
                    ->maxLength(200),
                SimpleRichEditor::make('content')
                    ->label(trans('cruds.news.fields.content'))
                    ->required()
                    ->json()
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('img')
                    ->label(trans('cruds.news.fields.img'))
                    ->hint(__('cruds.news.fields.img_employee_helper'))
                    ->hintColor('primary')
                    ->columnSpan(2)
                    ->collection('news')
                    ->acceptedFileTypes(['image/*']),
                DatePicker::make('start_date')
                    ->label(trans('global.start_date'))
                    ->required()
                    ->default(now())
                    ->hint(trans('global.start_date_helper'))
                    ->hintColor('primary'),
                DatePicker::make('end_date')
                    ->label(trans('global.end_date'))
                    ->nullable()
                    ->after('start_date')
                    ->hint(trans('global.end_date_helper'))
                    ->hintColor('primary'),
//                Forms\Components\TextInput::make('slug')
//                    ->label(trans('cruds.news.fields.slug'))
//                    ->nullable()
//                    ->maxLength(100)
//                    ->default(null),
                Toggle::make('active')
                    ->label(trans('global.active'))
                    ->required()
                    ->default(true)
                    ->inline(false),
                TextInput::make('sort')
                    ->label(trans('global.sort'))
                    ->required()
                    ->numeric()
                    ->default(function (Get $get) {
                        return News::where('company_id', $get('company_id'))->max('sort') + 1;
                    })
                    ->hidden(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $canUpdateNews = (bool) ($user?->can('Update:News'));

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($isSuperAdmin)
                    ->sortable(),
                TextColumn::make('title')
                    ->label(trans('cruds.news.fields.title'))
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label(trans('global.start_date'))
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(trans('global.end_date'))
                    ->date()
                    ->sortable(),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateNews),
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
            ->defaultSort('id', 'desc')
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->visible($isSuperAdmin),
                SelectFilter::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->options(ActiveEnum::class)
                    ->preload(),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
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
            'index'  => ListNewsEmployee::route('/'),
            'create' => CreateNewsEmployee::route('/create'),
            'edit'   => EditNewsEmployee::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<News>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<News> $builder */
        $builder = parent::getEloquentQuery()
            ->whereIn('news_category_id', NewsCategory::query()->where('name', self::$categoryName)->pluck('id'));
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);

        $user = auth()->user();
        if ($user && ! $user->is_platform_staff) {
            $builder->where('company_id', $user->company_id);
        }

        return $builder;
    }
}
