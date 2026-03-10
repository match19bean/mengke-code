<?php

namespace App\Filament\Resources\Ads;

use App\Enums\ActiveEnum;
use App\Enums\AdAreaEnum;
use App\Enums\AdTypeEnum;
use App\Filament\Resources\Ads\Pages\CreateAd;
use App\Filament\Resources\Ads\Pages\EditAd;
use App\Filament\Resources\Ads\Pages\ListAds;
use App\Models\Ad;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdResource extends Resource
{
    protected static ?string $model = Ad::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-photo';
    protected static string | \UnitEnum | null $navigationGroup = '廣告與行銷';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:Ad');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.ad.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.ad.title');
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $isPlatformAdmin = (bool) ($user?->is_platform_admin);
        $companyId = $user?->company_id;

        return $schema
            ->components([
                Select::make('company_id')
                    ->label(trans('cruds.company.title'))
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->hidden(! $isSuperAdmin)
                    ->default($companyId)
                    ->live()
                    ->preload(),
                Select::make('area')
                    ->label(trans('cruds.ad.fields.area'))
                    ->required()
                    ->options(AdAreaEnum::class)
                    ->live(),
                Hidden::make('type')
                    ->default(AdTypeEnum::DEFAULT),
                Select::make('type')
                    ->required()
                    ->label(trans('cruds.ad.fields.type'))
                    ->options(AdTypeEnum::class)
                    ->default(AdTypeEnum::DEFAULT)
                    ->hidden(function (Get $get) use ($isSuperAdmin, $isPlatformAdmin): bool {
                        return (! $isSuperAdmin || ! $isPlatformAdmin)
                            && ((int) $get('company_id') === 4);
                    }),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->label(trans('cruds.ad.fields.title'))
                    ->columnSpan(2),
                SpatieMediaLibraryFileUpload::make('img')
                    ->required()
                    ->label(trans('cruds.ad.fields.img'))
                    ->columnSpan(2)
                    ->collection('ad')
                    ->acceptedFileTypes(['image/*'])
                    ->hint(function (Get $get): string {
                        $area = $get('area');

                        if ($area instanceof \BackedEnum) {
                            $area = $area->value;
                        }

                        if ($area) {
                            return trans('cruds.ad.img_hint_area_' . $area);
                        }
                        return '請先選擇顯示位置，此處會顯示建議圖尺寸';
                    })
                    ->hintColor('primary'),
                TextInput::make('url')
                    ->label(trans('cruds.ad.fields.url'))
                    ->maxLength(200)
                    ->default(null)
                    ->activeUrl(),
                Toggle::make('is_target_blank')
                    ->label(trans('cruds.ad.fields.is_target_blank'))
                    ->required()
                    ->inline(false),
                DateTimePicker::make('start_date')
                    ->required()
                    ->label(trans('cruds.ad.fields.start_date'))
                    ->default(now())
                    ->hint(trans('global.start_date_helper')),
                DateTimePicker::make('end_date')
                    ->label(trans('cruds.ad.fields.end_date'))
                    ->after('start_date')
                    ->hint(trans('global.end_date_helper')),
                Toggle::make('active')
                    ->required()
                    ->default(true)
                    ->label(trans('global.active'))
                    ->inline(false),
                TextInput::make('sort')
                    ->required()
                    ->numeric()
                    ->label(trans('global.sort'))
                    ->default(function (Get $get) {
                        $maxSort = Ad::where('company_id', $get('company_id'))->max('sort');

                        return ($maxSort ?? 0) + 1;
                    })
                    ->hidden(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin);
        $isPlatformAdmin = (bool) ($user?->is_platform_admin);
        $canUpdateAd = (bool) ($user?->can('Update:Ad'));

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort')
                    ->label(trans('global.sort'))
                    ->sortable(),
                TextColumn::make('company.name')
                    ->badge()
                    ->label(trans('cruds.company.fields.name'))
                    ->visible($isSuperAdmin || $isPlatformAdmin),
                TextColumn::make('type')
                    ->badge()
                    ->label(trans('cruds.ad.fields.type')),
                TextColumn::make('title')
                    ->label(trans('cruds.ad.fields.title'))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('area')
                    ->badge()
//                    ->color('primary')
                    ->label(trans('cruds.ad.fields.area')),
                SpatieMediaLibraryImageColumn::make('img')
                    ->label(trans('cruds.ad.fields.img'))
                    ->collection('ad'),
                TextColumn::make('start_date')
                    ->label(trans('cruds.ad.fields.start_date'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(trans('cruds.ad.fields.end_date'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                ToggleColumn::make('active')
                    ->label(trans('cruds.news.fields.active'))
                    ->disabled(fn (): bool => ! $canUpdateAd),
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
            ])
            ->defaultSort('sort', 'asc')
            ->reorderable('sort')
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label(trans('cruds.company.title'))
                    ->preload()
                    ->visible($isSuperAdmin),
                SelectFilter::make('type')
                    ->label(trans('cruds.ad.fields.type'))
                    ->options(AdTypeEnum::class),
                SelectFilter::make('active')
                    ->label(trans('cruds.ad.fields.active'))
                    ->options(ActiveEnum::class)
                    ->preload()
                    ->default(),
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
            'index'  => ListAds::route('/'),
            'create' => CreateAd::route('/create'),
            'edit'   => EditAd::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Ad>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Ad> $query */
        $query = parent::getEloquentQuery();

        return $query;
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
