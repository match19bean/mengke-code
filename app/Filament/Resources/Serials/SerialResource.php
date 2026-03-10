<?php

namespace App\Filament\Resources\Serials;

use App\Enums\LangEnum;
use App\Enums\SerialStatusEnum;
use App\Enums\SerialTypeEnum;
use App\Filament\Forms\Components\SimpleRichEditor;
use App\Filament\Resources\Serials\Pages\CreateSerial;
use App\Filament\Resources\Serials\Pages\EditSerial;
use App\Filament\Resources\Serials\Pages\ListSerials;
use App\Filament\Resources\Serials\Pages\ViewSerial;
use App\Models\Serial;
use App\Models\SerialCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class SerialResource extends Resource
{
    protected static ?string $model = Serial::class;

    protected static string | \BackedEnum | null $navigationIcon = 'ri-book-shelf-fill';
    protected static string | \UnitEnum | null $navigationGroup = '連載專欄管理';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Serial');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.serial.title');
    }

    public static function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                Wizard::make([
                    Step::make('basic')
                        ->label(__('cruds.serial.step.basic'))
                        ->icon('ri-lightbulb-flash-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                TextInput::make('name')
                                    ->label(__('cruds.serial.fields.name'))
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(1),
                                TextInput::make('title')
                                    ->label(__('cruds.serial.fields.title'))
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(1),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Select::make('type')
                                    ->label(__('cruds.serial.fields.type'))
                                    ->options(SerialTypeEnum::class)
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(fn ($state, callable $set) => $set('category_id', null)),

                                Select::make('category_id')
                                    ->label(__('cruds.serial.fields.category'))
                                    ->required()
                                    ->options(function (callable $get) {
                                        $type = $get('type');
                                        $typeEnum = $type instanceof SerialTypeEnum
                                            ? $type
                                            : SerialTypeEnum::tryFrom((int) $type);

                                        $query = SerialCategory::query()->valid();

                                        return $typeEnum === SerialTypeEnum::SERIAL
                                            ? $query->where('type', SerialTypeEnum::SERIAL)->pluck('name', 'id')
                                            : $query->where('type', SerialTypeEnum::SECTION)->pluck('name', 'id');
                                    })
                                    ->reactive(),

                                Select::make('lang')
                                    ->label(__('cruds.serial.fields.language'))
                                    ->required()
                                    ->options(LangEnum::class)
                                    ->default(LangEnum::ZH_TW),
                            ]),
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 2,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                Select::make('author_id')
                                    ->label(__('cruds.serial.fields.author'))
                                    ->required()
                                    ->relationship('author', 'name'),
                                Select::make('status')
                                    ->label(__('cruds.serial.fields.status'))
                                    ->options(SerialStatusEnum::class)
                                    ->default(SerialStatusEnum::DRAFT)
                                    ->disabled(),
                            ]),
                            SpatieMediaLibraryFileUpload::make('img')
                                ->required()
                                ->hint(trans('cruds.posts.fields.cover_helper'))
                                ->hintColor('primary')
                                ->label(trans('cruds.serial.fields.cover'))
                                ->columnSpan(2)
                                ->collection('serial-cover'),
                            SpatieTagsInput::make('tags')
                                ->label(trans('cruds.serial.fields.tags'))
                                ->type('serial')
                                ->hint(trans('global.tags_helper'))
                                ->hintColor('primary')
                                ->columnSpanFull(),
                        ]),
                    Step::make('details')
                        ->label(__('cruds.serial.step.details'))
                        ->icon('ri-shopping-cart-line')
                        ->schema([
                            Grid::make([
                                'sm' => 1,  // 小螢幕 (sm) 時每行顯示一個
                                'md' => 3,  // 大螢幕 (lg) 時每行顯示兩個
                            ])->schema([
                                SimpleRichEditor::make('description')
                                    ->label(__('cruds.serial.fields.description'))
                                    ->json()
                                    ->required()
                                    ->columnSpanFull(),
                                DatePicker::make('publish_date')
                                    ->label(__('cruds.serial.fields.publish_date'))
                                    ->hint(trans('cruds.serial.fields.publish_date_hint'))
                                    ->hintColor('primary')
                                    ->required(),
                                DatePicker::make('start_date')
                                    ->label(__('cruds.serial.fields.start_date'))
                                    ->hint(trans('cruds.serial.fields.start_date_hint'))
                                    ->hintColor('primary')
                                    ->required(),
                                DatePicker::make('end_date')
                                    ->label(__('cruds.serial.fields.end_date'))
                                    ->nullable()
                                    ->after('start_date')
                                    ->hint(trans('cruds.serial.fields.end_date_hint'))
                                    ->hintColor('primary'),
                            ]),
                        ]),
                ])->skippable()->columnSpanFull()
                    ->submitAction(new HtmlString(Blade::render(<<<BLADE
                        <x-filament::button
                                type="submit"
                                size="md">保存</x-filament::button>
                    BLADE))),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('type')
                    ->label(__('cruds.serial.fields.category'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),
                TextColumn::make('author.name')
                    ->label(__("cruds.serial.fields.author"))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('cruds.serial.fields.name'))
                    ->url(function (Serial $record): string {
                        if ($record->type == SerialTypeEnum::SECTION) {
                            return route('platform.sections.show', ['section' => $record->ulid]);
                        } else {
                            return route('platform.serials.show', ['serial' => $record->ulid]);
                        }

                    })->openUrlInNewTab()
                    ->searchable(),
                TextColumn::make('title')
                    ->label(__('cruds.serial.fields.title'))
                    ->searchable(),
                TextColumn::make('category_name')
                    ->label(__('cruds.serial.fields.category'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($record) => match ($record->type) {
                        SerialTypeEnum::SERIAL  => 'purple',
                        SerialTypeEnum::SECTION => 'teal',
                        default                 => 'gray',
                    }),
                TextColumn::make('lang')
                    ->label(__('cruds.serial.fields.language'))
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),
                TextColumn::make('units_count')
                    ->label(__('cruds.serial.fields.units'))
                    ->numeric()
                    ->color('primary')
                    ->getStateUsing(fn ($record) => $record->units()->count())
                    ->url(function (Serial $record) {
                        return ViewSerial::getUrl(['record' => $record->id]);
                    })
                    ->alignment(Alignment::Center)
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('cruds.serial.fields.start_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('cruds.serial.fields.end_date'))
                    ->date()
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('cruds.serial.fields.status'))
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state->color() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state->getLabel() ?? 'Unknown'),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('cruds.serial.fields.status'))
                    ->options(SerialStatusEnum::class)
                    ->placeholder('請選擇課程狀態篩選'),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListSerials::route('/'),
            'create' => CreateSerial::route('/create'),
            'edit'   => EditSerial::route('/{record}/edit'),
            'view'   => ViewSerial::route('/{record}'),
        ];
    }

    /**
     * @return Builder<Serial>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Serial> $query */
        $query = parent::getEloquentQuery();

        return $query
            ->latest()
            ->with(['serialCategory', 'sectionCategory']);
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
