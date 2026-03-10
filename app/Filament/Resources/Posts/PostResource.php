<?php

namespace App\Filament\Resources\Posts;

use App\Enums\PostStatusEnum;
use App\Filament\Forms\Components\PreviewPost;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\PostsCategory;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Component as Livewire;

/**
 * App\Models\Post
 *
 * @property int $id
 * @property string $title
 * @property PostStatusEnum $active
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 *                                 ...
 */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-article-line';

    protected static string | \UnitEnum | null $navigationGroup = '論壇管理';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_forum && $user->can('ViewAny:Post');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.posts.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.posts.title');
    }

    public static function form(Schema $schema): Schema
    {
        // 取得 header referer
        // 因為 Wizard Next Step 是透過 Livewire update 去 render
        // 所以無法透過 request()->getRequestUri() 判斷，會抓到 livewire/update
        $referer = request()->header('referer');
        $isEditing = false;
        $isUnPublished = true;
        $isPublished = false;
        /** @var Post|null $record */
        $record = $schema->getRecord();

        // 判断 referer 结尾是 'edit'
        if ($referer && Str::endsWith($referer, 'edit')) {
            $isEditing = true;
        }

        if ($record?->active === PostStatusEnum::PUBLISHED) {
            $isUnPublished = false;
            $isPublished = true;
        }
        $user = auth()->user();
        $isPlatformStaff = (bool) ($user?->is_platform_staff);
        $companyId = $user?->company_id;
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $isPlatformAdmin = (bool) ($user?->is_platform_admin);
        $hasMemberRole = (bool) ($user?->hasRole('member'));

        return $schema
            ->components([
                Wizard::make([
                    Step::make('layout')
                        ->label(__('cruds.posts.step.layout'))
                        ->icon('ri-layout-3-line')
                        ->schema([
                            Select::make('layout')
                                ->label('Layout')
                                ->options([
                                    '1' => '預設空白',
                                    '2' => 'layout2',
                                    '3' => 'layout3',
                                ])->default(1)
                                ->live()
                                ->required()
                                ->afterStateUpdated(function (callable $set, $state) {
                                    $imagePath = match ($state) {
                                        '1'     => '/messageImage_1724228484245_0123.jpg',
                                        '2'     => '/1724228517068_0.jpg',
                                        '3'     => '/messageImage_1724228484245_0.jpg',
                                        default => null,
                                    };

                                    // 確保傳遞的是字串
                                    $set('layout_image', $imagePath);
                                }),
                            View::make('filament.components.layout-image-preview')
                                ->statePath('layout_image'),
                        ])->hidden(), // 版型設定先隱藏
                    Step::make('setting')
                        ->label(__('cruds.posts.step.setting'))
                        ->icon('ri-list-settings-line')
                        ->schema([
                            Select::make('company_id')
                                ->label(trans('cruds.company.title'))
                                ->required()
                                ->relationship(name: 'company', titleAttribute: 'name')
                                ->visible($isPlatformStaff)
                                ->default($companyId)
                                ->preload()
                                ->live(),

                            //                            TextInput::make('posts_category_id'),

                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 1,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Fieldset::make('posts_category')->key('posts_category')->label('文章分類')
                                    ->schema([
                                        //                                        Select::make('parent')->dehydrated(false)
                                        //                                            ->key('parent_category')
                                        //                                            ->label('選擇父類別')
                                        //                                            ->options(PostsCategory::valid()->root()->pluck('name', 'id')) // 只顯示父分類
                                        //                                            ->columnSpan(1)
                                        //                                            ->afterStateUpdated(fn (callable $set) => $set('id', null))  // 當父分類變更時，將子分類設為 null
                                        //                                            ->live()
                                        //                                            ->reactive(),
                                        Select::make('posts_category_id')
                                            ->key('child_category')
                                            ->label('選擇類別')
                                            ->columnSpan(1)
                                            ->required()
                                            ->default(fn (): ?int => PostsCategory::valid()->root()->value('id'))
                                            ->options(
                                                function (Get $get): array {
                                                    $parentId = $get('parent');
                                                    if ($parentId) {
                                                        return PostsCategory::query()
                                                            ->where('parent', $parentId)
                                                            ->pluck('name', 'id')
                                                            ->toArray();
                                                    }

                                                    return PostsCategory::query()
                                                        ->pluck('name', 'id')
                                                        ->toArray();
                                                }
                                            )->live()
                                            ->reactive()
                                            ->afterStateUpdated(
                                                function (Set $set, ?string $state, ?string $old, Livewire $livewire) {
                                                    /** @var CreatePost $livewire */
                                                    $livewire->data['posts_category_id'] = $state;
                                                }
                                            )->afterStateHydrated(
                                                function (Set $set, $state, Livewire $livewire) {
                                                    /** @var CreatePost $livewire */
                                                    // 初始載入時設置子分類的選項
                                                    $postsCategoryId = $livewire->data['posts_category_id'] ?? null;

                                                    if ($postsCategoryId !== null) {
                                                        $set('posts_category_id', $postsCategoryId);
                                                    }
                                                }
                                            ),
                                    ]),
                            ])->key('category-section'),
                            //                            SpatieMediaLibraryFileUpload::make('cover')
                            //                                ->required()
                            //                                ->image()
                            //                                ->maxSize(4096)
                            //                                ->label(trans('cruds.posts.fields.cover'))
                            //                                ->hint(__('cruds.posts.fields.cover_helper'))
                            //                                ->hintColor('primary')
                            //                                ->collection('post-cover'),

                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                DatePicker::make('start_date')
                                    ->label(__('cruds.posts.fields.start_date'))
                                    ->required()
                                    ->hint(trans('global.start_date_helper'))
                                    ->hintColor('primary')
                                    ->default(Carbon::now()),
                                DatePicker::make('end_date')
                                    ->label(__('cruds.posts.fields.end_date'))
                                    ->nullable()
                                    ->after('start_date')
                                    ->hint(trans('global.end_date_helper'))
                                    ->hintColor('primary'),
                                TextInput::make('sort')
                                    ->required()
                                    ->numeric()
                                    ->hint(trans('cruds.posts.fields.sort_helper'))
                                    ->hintColor('primary')
                                    ->label(__('cruds.posts.fields.sort'))
                                    ->default(999)
                                    ->visible($isSuperAdmin || $isPlatformAdmin),
                                Hidden::make('sort')
                                    ->default(999)
                                    ->visible($hasMemberRole),
                                Select::make('active')
                                    ->label(__('cruds.posts.fields.status'))
                                    ->options(PostStatusEnum::class)
                                    ->default(PostStatusEnum::DRAFT)
                                    ->disabled(),
                                // Forms\Components\TextInput::make('slug')
                                //     ->maxLength(100)
                                //     ->label(__('cruds.posts.fields.slug'))
                                //     ->default(null),
                            ]),
                            SpatieTagsInput::make('tags')
                                ->label(trans('cruds.posts.fields.tags'))
                                ->hint(trans('cruds.posts.fields.tags_helper'))
                                ->hintColor('primary')
                                ->type('post'),
                        ]),
                    Step::make('overview')
                        ->label(__('cruds.posts.step.overview'))
                        ->icon('ri-edit-2-line')
                        ->schema([
                            TextInput::make('title')
                                ->required()
                                ->maxLength(60)
                                ->hint(__('cruds.posts.fields.title_helper'))
                                ->hintColor('primary')
                                ->label(__('cruds.posts.fields.title')),
                            SpatieMediaLibraryFileUpload::make('cover')
                                ->required()
                                ->label(trans('cruds.posts.fields.cover'))
                                ->hint(__('cruds.posts.fields.cover_helper'))
                                ->hintColor('primary')
                                ->columnSpan(2)
                                ->collection('post-cover')
                                ->maxFiles(1)
                                ->image()
                                ->imageEditor()
                                ->imageResizeTargetWidth('1280')
                                ->imageResizeTargetHeight('768')
                                ->acceptedFileTypes(['image/*']),
                            Textarea::make('overview')
                                ->required()
                                ->maxLength(255)
                                ->hint(__('cruds.posts.fields.overview_helper'))
                                ->hintColor('primary')
                                ->label(__('cruds.posts.fields.overview'))
                                ->columnSpanFull(),
                        ]),
                    Step::make('edit')
                        ->label(__('cruds.posts.step.edit'))
                        ->icon('ri-edit-2-line')
                        ->schema([
                            StandardRichEditor::make('content')
                                ->label(__('cruds.posts.fields.content'))
                                ->required()
                                ->json()
                                ->columnSpanFull(),
                            PreviewPost::make('preview')
                                ->live()
                                ->label('預覽')
                                ->disabled(),
                        ]),
                ])->columnSpanFull()
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    	@if($isPublished)<span class="text-danger-500 font-bold px-3">這篇文章已經發布，保存後文章會下架並重新審核上架!!</span>@endif
                        <x-filament::button
                            type="submit"
                            size="md">保存</x-filament::button>   
                        {{--  @if($isEditing)
                            <x-filament::button
                                type="submit"
                                size="md">保存</x-filament::button>
                        @else
                            <x-filament::button
                                type="submit"
                                size="md" wire:click="savePost(false)"
                                class="mr-5">保存草稿</x-filament::button>

                            <x-filament::button
                                type="submit"
                                size="md"
                                wire:click="savePost(true)">發布文章</x-filament::button>
                        @endif --}}
                    BLADE, ['isEditing' => $isEditing, 'isUnPublished' => $isUnPublished, 'isPublished' => $isPublished]))),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $canUpdatePost = (bool) ($user?->can('Update:Post'));
        $canDeletePost = (bool) ($user?->can('Delete:Post'));
        $canForceDeletePost = (bool) ($user?->can('ForceDelete:Post'));
        $canRestorePost = (bool) ($user?->can('Restore:Post'));

        return $table
            ->columns([
                TextColumn::make('active')
                    ->label(__('cruds.posts.fields.status'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),
                TextColumn::make('postsCategory.name')
                    ->label(trans('cruds.posts.fields.posts_category_id'))
                    ->sortable(),
                TextColumn::make('title')
                    ->label(__('cruds.posts.fields.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('start_date')
                    ->label(__('cruds.posts.fields.start_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('cruds.posts.fields.end_date'))
                    ->placeholder('無限期')
                    ->sortable(),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($isSuperAdmin)
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('cruds.posts.fields.slug'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort')
                    ->label(__('cruds.posts.fields.sort'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->visible($isSuperAdmin),
                SelectFilter::make('postsCategory')
                    ->relationship('postsCategory', 'name')
                    ->label(trans('cruds.posts.fields.posts_category_id'))
                    ->preload(),
                SelectFilter::make('active')
                    ->label(__('cruds.posts.fields.status'))
                    ->options(PostStatusEnum::class)
                    ->placeholder('請選擇文章狀態篩選'),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                // Tables\Actions\ViewAction::make(),
                EditAction::make()
                    ->visible(fn ($record) => $canUpdatePost && $record->active !== PostStatusEnum::PUBLISHED),
                DeleteAction::make()
                    ->visible(fn ($record) => $canDeletePost && $record->active !== PostStatusEnum::PUBLISHED),
                ForceDeleteAction::make()
                    ->visible(function (Post $record) use ($canForceDeletePost): bool {
                        if (! $canForceDeletePost) {
                            return false;
                        }

                        return $record->trashed();
                    }),
                RestoreAction::make()
                    ->visible(function (Post $record) use ($canRestorePost): bool {
                        if (! $canRestorePost || $record->active == PostStatusEnum::PUBLISHED) {
                            return false;
                        }

                        return $record->trashed();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                    // Tables\Actions\ForceDeleteBulkAction::make(),
                    // Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateDescription(__('cruds.posts.empty'))
            ->emptyStateActions([
                Action::make('create')
                    ->label(__('cruds.posts.create'))
                    ->url(PostResource::getUrl('create'))
                    ->icon('ri-add-fill')
                    ->button(),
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
            'index'  => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            // 'view'   => Pages\ViewPost::route('/{record}'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Post>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Post> $builder */
        $builder = parent::getEloquentQuery()
            ->latest();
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
