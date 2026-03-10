<?php

namespace App\Filament\Resources\Authors;

use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\Authors\Pages\CreateAuthor;
use App\Filament\Resources\Authors\Pages\EditAuthor;
use App\Filament\Resources\Authors\Pages\ListAuthors;
use App\Models\Author;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = '連載專欄管理';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Author');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.author.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('cruds.author.fields.name'))
                    ->hint(trans('cruds.author.fields.name_hint'))
                    ->hintColor('primary')
                    ->required()
                    ->maxLength(20),
                TextInput::make('nickname')
                    ->label(__('cruds.author.fields.nickname'))
                    ->hint(trans('cruds.author.fields.nickname_hint'))
                    ->hintColor('primary')
                    ->required()
                    ->maxLength(20),
                TextInput::make('title')
                    ->label(__('cruds.author.fields.title'))
                    ->hint(trans('cruds.author.fields.title_hint'))
                    ->hintColor('primary')
                    ->maxLength(20),
                SpatieMediaLibraryFileUpload::make('img')
                    ->label(trans('cruds.author.fields.avatar'))
                    ->hint(trans('cruds.author.fields.avatar_hint'))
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
                    ->label(trans('cruds.author.fields.avatar'))
                    ->getStateUsing(function ($record) {
                        $url = $record->getFirstMediaUrl('avatars');
                        $imageUrl = !empty($url) ? $url : '/assets/img/celebrities/blank.png';
                        return  "<img src='{$imageUrl}' class='rounded-full border-gray-300 shadow-md w-12 h-12' alt='Avatar'>";
                    })->alignCenter()->html(),
                TextColumn::make('name')
                    ->label(__('cruds.author.fields.name'))
                    ->searchable(),
                TextColumn::make('nickname')
                    ->label(__('cruds.author.fields.nickname'))
                    ->searchable(),
                TextColumn::make('title')
                    ->label(__('cruds.author.fields.title'))
                    ->searchable(),
                IconColumn::make('active')
                    ->label(__('cruds.author.fields.active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('cruds.author.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('cruds.author.fields.updated_by'))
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
            'index'  => ListAuthors::route('/'),
            'create' => CreateAuthor::route('/create'),
            'edit'   => EditAuthor::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Author>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Author> $query */
        $query = parent::getEloquentQuery();

        return $query;
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
