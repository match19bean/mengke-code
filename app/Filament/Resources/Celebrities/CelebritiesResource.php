<?php

namespace App\Filament\Resources\Celebrities;

use App\Filament\Forms\Components\PreviewCelebrities;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Forms\Components\StandardRichEditor;
use App\Filament\Resources\Celebrities\Pages\CreateCelebrities;
use App\Filament\Resources\Celebrities\Pages\EditCelebrities;
use App\Filament\Resources\Celebrities\Pages\ListCelebrities;
use App\Filament\Resources\Celebrities\Pages\ViewCelebrities;
use App\Models\Celebrities;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class CelebritiesResource extends Resource
{
    protected static ?string $model = Celebrities::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-user-star-fill';
    protected static string | \UnitEnum | null $navigationGroup = '論壇管理';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:Celebrities');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.celebrities.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.celebrities.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->columns(2)
                    ->schema([
                    Toggle::make('active')
                        ->columnStart(2)
                        ->label(trans('cruds.celebrities.fields.active'))
                        ->hint(trans('cruds.celebrities.fields.active_hint'))
                        ->hintColor('primary')
                        ->onColor('success')
                        ->offColor('gray')
                        ->inline(false)
                        ->disabled()
                        ->onIcon('heroicon-m-check')
                        ->offIcon('heroicon-m-minus'),
                ]),
                TextInput::make('name')
                    ->label(trans('cruds.celebrities.fields.name'))
                    ->required()
                    ->maxLength(200),
                TextInput::make('position')
                    ->label(trans('cruds.celebrities.fields.position'))
                    ->required()
                    ->maxLength(200),
                TextInput::make('title')
                    ->label(trans('cruds.celebrities.fields.title'))
                    ->required()
                    ->maxLength(200),
                TextInput::make('sort')
                    ->label(trans('cruds.celebrities.fields.sort'))
                    ->required()
                    ->numeric()
                    ->default(1),
                SpatieMediaLibraryFileUpload::make('img')
                    ->required()
                    ->label(trans('cruds.celebrities.fields.img'))
                    ->hint(__('cruds.posts.fields.cover_helper'))
                    ->hintColor('primary')
                    ->columnSpan(2)
                    ->collection('celebrities')
                    ->maxFiles(1)
                    ->image()
                    ->imageEditor()
                    ->imageResizeTargetWidth('300')
                    ->imageResizeTargetHeight('225')
                    ->acceptedFileTypes(['image/*']),
                SimpleRichEditor::make('profile')
                    ->label(trans('cruds.celebrities.fields.profile'))
                    ->json()
                    ->columnSpanFull(),
                SimpleRichEditor::make('biography')
                    ->label(trans('cruds.celebrities.fields.biography'))
                    ->json()
                    ->columnSpanFull(),
                StandardRichEditor::make('content')
                    ->label(trans('cruds.celebrities.fields.content'))
                    ->json()
                    ->columnSpanFull(),
                DatePicker::make('start_date')
                    ->label(trans('cruds.celebrities.fields.start_date'))
                    ->default(Carbon::now())
                    ->required(),
                DatePicker::make('end_date')
                    ->label(trans('cruds.celebrities.fields.end_date'))
                    ->nullable()
                    ->after('start_date'),
                // Forms\Components\TextInput::make('slug')
                //     ->label(trans('cruds.celebrities.fields.slug'))
                //     ->hint('預設連結是流水號，http://aitehub.test/admin/celebrities/1')
                //     ->maxLength(100)
                //     ->default(null),
                SpatieTagsInput::make('tags')
                    ->label(trans('cruds.celebrities.fields.tags'))
                    ->type('celebrities')
                    ->hint(trans('global.tags_helper'))
                    ->hintColor('primary')
                    ->columnSpanFull(),
                PreviewCelebrities::make('preview')
                    ->live()
                    ->label('預覽')
                    ->disabled(),
                Toggle::make('active')
                    ->label(trans('cruds.celebrities.fields.active'))
                    ->required()
                    ->hidden()
                    ->default(false)
                    ->inline(true),
                // Forms\Components\View::make('components.platform.celebrities.preview')
                //     ->label('')
                //     ->columnSpanFull(),

            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(trans('cruds.celebrities.fields.name'))
                    ->searchable(),
                TextColumn::make('title')
                    ->label(trans('cruds.celebrities.fields.title'))
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label(trans('cruds.celebrities.fields.start_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(trans('cruds.celebrities.fields.end_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('likes')
                    ->label(trans('cruds.celebrities.fields.likes'))
                    ->numeric()
                    ->sortable()
                    ->getStateUsing(function ($record) {
                        return $record->viaLoveReactant()->getReactionTotal()->getCount();
                    }),
                TextColumn::make('slug')
                    ->label(trans('cruds.celebrities.fields.slug'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort')
                    ->label(trans('cruds.celebrities.fields.sort'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('active')
                    ->label(trans('cruds.celebrities.fields.active'))
                    ->boolean(),
                TextColumn::make('created_by')
                    ->label(trans('cruds.celebrities.fields.created_by'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_by')
                    ->label(trans('cruds.celebrities.fields.updated_by'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label(trans('cruds.celebrities.fields.deleted_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(trans('cruds.celebrities.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(trans('cruds.celebrities.fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                ViewAction::make(),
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
            'index'  => ListCelebrities::route('/'),
            'create' => CreateCelebrities::route('/create'),
            'view'   => ViewCelebrities::route('/{record}'),
            'edit'   => EditCelebrities::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Celebrities>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Celebrities> $query */
        $query = parent::getEloquentQuery();

        return $query
            ->latest()
            ->with('loveReactant', 'loveReactant.reactionTotal');
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
