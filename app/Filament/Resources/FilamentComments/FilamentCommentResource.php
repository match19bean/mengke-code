<?php

namespace App\Filament\Resources\FilamentComments;

use App\Filament\Resources\FilamentComments\Pages\EditFilamentComment;
use App\Filament\Resources\FilamentComments\Pages\ListFilamentComments;
use App\Models\FilamentComment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class FilamentCommentResource extends Resource
{
    protected static ?string $model = FilamentComment::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-message-2-line';
    protected static string | \UnitEnum | null $navigationGroup = '全站管理';
    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:FilamentComment');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.comment.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.comment.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label(__('cruds.comment.fields.user'))
                    ->relationship('user', 'name')
                    ->required()->disabled(),
                TextInput::make('subject_type')
                    ->label(__('cruds.comment.fields.subject_type'))
                    ->required()
                    ->maxLength(255)->readOnly(),
                Select::make('subject_id')
                    ->label(__('cruds.comment.fields.subject'))
                    ->relationship('subject', 'id')
                    ->required()->disabled(),
                Textarea::make('comment')
                    ->label(__('cruds.comment.fields.comment'))
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('subject_type')
                    ->label(__('cruds.comment.fields.subject_type'))
                    ->formatStateUsing(function (string $state): string {
                        $modelArray = explode('\\', strtolower($state));
                        return __("cruds." . end($modelArray) . ".title");
                    }),
                TextColumn::make('subject.title')
                    ->label(__('cruds.comment.fields.post_title'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(), // 允許搜尋關聯的文章標題,
                TextColumn::make('user.name')
                    ->label(__('cruds.comment.fields.user'))
                    ->numeric()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('comment')
                    ->label(__('cruds.comment.fields.comment'))
                    ->icon('ri-corner-down-right-fill')
                    ->description(function (FilamentComment $record): string {
                        $subject = $record->subject;
                        $title = $subject ? data_get($subject, 'title') : null;

                        return is_string($title) ? $title : '';
                    }, position: 'above')
                    ->searchable()
                    ->html(),
                TextColumn::make('created_at')
                    ->label(__('cruds.comment.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label(__('cruds.comment.fields.deleted_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])->recordUrl(function (FilamentComment $record) {

                $subjectType = $record->subject_type;
                $subjectId = $record->subject_id;

                // 將Model命名空間轉換為路由名稱格式
                // 移除 'App\Models\' 後轉小寫再將單字轉為複數
                $routeBase = Str::plural(strtolower(str_replace(['App\\Models\\', '\\'], ['', '.'], $subjectType)));

                if ($routeBase && $subjectId) {
                    return route("platform.{$routeBase}.show", $subjectId);
                }

                return false;
            });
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
            'index' => ListFilamentComments::route('/'),
            'edit'  => EditFilamentComment::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<FilamentComment>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<FilamentComment> $query */
        $query = parent::getEloquentQuery();

        return $query->latest()->with('subject');
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
