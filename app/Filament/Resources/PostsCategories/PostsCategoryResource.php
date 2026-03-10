<?php

namespace App\Filament\Resources\PostsCategories;

use App\Filament\Resources\PostsCategories\Pages\CreatePostsCategory;
use App\Filament\Resources\PostsCategories\Pages\EditPostsCategory;
use App\Filament\Resources\PostsCategories\Pages\ListPostsCategories;
use App\Filament\Resources\PostsCategories\Pages\ViewPostsCategory;
use App\Models\PostsCategory;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsCategoryResource extends Resource
{
    protected static ?string $model = PostsCategory::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = '論壇管理';
    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return ($user->is_super_admin || $user->is_platform_admin)
            && $user->can('ViewAny:PostsCategory');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.postsCategory.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.postsCategory.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $schema
            ->components([
                TextInput::make('name')
                    ->label(trans('cruds.postsCategory.fields.name'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(20),

                TextInput::make('links')
                    ->label(trans('cruds.postsCategory.fields.links'))
                    ->maxLength(100)
                    ->prefix(url('/').'/')
                    ->placeholder(fn ($get) => 'posts/category/'.$get('id'))
                    ->live()
                    ->suffixActions([
                        Action::make('點擊測試')
                            ->icon('ri-external-link-line')
                            ->color(fn ($get) => $get('links') ? 'primary' : 'secondary') // 動態變色
                            ->url(fn ($get) => $get('links') ? url($get('links')) : url('/posts/category/'.$get('id')))
                            ->openUrlInNewTab()
                            ->disabled(fn ($get) => ! $get('links')),
                    ])->visible($isSuperAdmin),
                Select::make('hierarchy')
                    ->label(trans('cruds.postsCategory.fields.hierarchy'))
                    ->options([
                        0 => __('cruds.postsCategory.fields.parent'),
                        1 => __('cruds.postsCategory.fields.child'),
                    ])  // 當 hierarchy 欄位改變時，立即更新表單
                    ->afterStateHydrated(function (callable $set, $state, Get $get) {
                        $set('hierarchy', $get('parent') > 1 ? 1 : 0);
                    })
                    ->afterStateUpdated(fn (callable $set) => $set('parent', 0))
                    ->live()
                    ->dehydrated(false)->visible($isSuperAdmin),
                // Forms\Components\Hidden::make('parent'),
                Select::make('parent')
                    ->label(trans('cruds.postsCategory.fields.parent'))
                    ->relationship('getParent', 'name')
                    ->options(PostsCategory::valid()->root()->pluck('name', 'id')) // 只顯示父分類
                    ->required(fn (Get $get) => $get('hierarchy') === 'child')  // 當 hierarchy 為 child 時，parent 欄位為必填
                    ->visible(fn (Get $get) => $get('hierarchy') != 0),  // 當 hierarchy 為 child 時，顯示 parent 欄位
                Select::make('popup_position')
                    ->label(trans('cruds.postsCategory.fields.position'))
                    ->default('right')
                    ->required()
                    ->options([
                        'left'  => __('cruds.postsCategory.fields.left'),
                        'right' => __('cruds.postsCategory.fields.right'),
                    ])->visible($isSuperAdmin),
                TextInput::make('sort')
                    ->label(__('cruds.postsCategory.fields.sort'))
                    ->required()
                    ->numeric()
                    ->default(1),
                Toggle::make('active')
                    ->label(trans('global.active'))
                    ->required()
                    ->default(true)
                    ->inline(false),

            ]);
    }

    public static function table(Table $table): Table
    {
        // 設置所有欄位的默認配置
        Column::configureUsing(function (Column $column): void {
            $column->alignCenter();  // 只針對這個表格的所有欄位進行居中對齊
        });

        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('hierarchy')
                    ->label(trans('cruds.postsCategory.fields.hierarchy'))
                    ->formatStateUsing(function ($record) {
                        return $record->parent == 0 ? '父類別' : '子類別';  // parent 為 0 顯示 'A'，其他顯示 'B'
                    })->getStateUsing(function ($record) {
                        // 這裡可以打印出 parent 的值，確認它是否正確
                        return $record->parent;
                    })->visible($isSuperAdmin),
                TextColumn::make('parent')
                    ->label(trans('cruds.postsCategory.fields.parent'))
                    ->placeholder('-')
                    ->getStateUsing(function ($record) {
                        return $record->getParent?->name;
                    })->searchable(query: function (Builder $query, string $search): Builder {
                        // 搜尋 getParent 關聯的 name 欄位
                        return $query->orWhereHas('getParent', function (Builder $query) use ($search) {
                            $query->where('name', 'like', "%{$search}%");
                        });
                    })->visible($isSuperAdmin),
                TextColumn::make('name')
                    ->label(trans('cruds.postsCategory.fields.name'))
                    ->searchable(),
                IconColumn::make('popup_position')
                    ->label(trans('cruds.postsCategory.fields.position'))
                    ->icon(fn (string $state): string => match ($state) {
                        'left'  => 'ri-menu-fold-fill',
                        'right' => 'ri-menu-unfold-fill',
                        default => 'ri-more-fill',
                    })
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('links')
                    ->label(trans('cruds.postsCategory.fields.links'))
                    ->alignStart()
                    ->icon('ri-external-link-line')
                    ->iconPosition(IconPosition::After)
                    ->prefix(url('/'))
                    ->getStateUsing(fn (PostsCategory $record): string => $record->links ? '/'.$record->links : '/posts/category/'.$record->id)
                    ->url(function (PostsCategory $record): string {// todo:URL開頭是aitehub不是timelesspub
                        if ($record->links) {
                            return url($record->links);
                        } else {
                            return url('posts/category/'.$record->id);
                        }
                    })
                    ->openUrlInNewTab()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort')
                    ->label(trans('global.sort'))
                    ->sortable(),
                TextColumn::make('updatedUser.name')
                    ->label(trans('global.updated_by'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(trans('global.updated_at'))
                    ->dateTime('Y-m-d H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active')),
            ])
            ->filters([
                SelectFilter::make('parent')
                    ->label(trans('cruds.postsCategory.fields.hierarchy'))
                    ->options([
                        'parent' => '父類別',
                        'child'  => '子類別',
                    ])
                    ->query(function (Builder $query, array $data) {
                        return match ($data['value']) {
                            'parent' => $query->where('parent', 0),     // 篩選 parent = 0 (父類別)
                            'child'  => $query->where('parent', '>', 0), // 篩選 parent > 0 (子類別)
                            default  => $query,                         // 預設返回所有資料
                        };
                    })
                    ->preload(),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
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
            'index'  => ListPostsCategories::route('/'),
            'create' => CreatePostsCategory::route('/create'),
            'view'   => ViewPostsCategory::route('/{record}'),
            'edit'   => EditPostsCategory::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<PostsCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<PostsCategory> $query */
        $query = parent::getEloquentQuery();

        return $query->orderBy('sort', 'ASC')->with('getParent');
    }
}
