<?php

namespace App\Filament\Resources\Events;

use App\Enums\ActiveEnum;
use App\Enums\EventTypeEnum;
use App\Filament\Pages\BindEventProduct;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Session;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-percent-badge';
    protected static string | \UnitEnum | null $navigationGroup = '廣告與行銷';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:Event');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.event.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.event.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label(trans('cruds.event.fields.type'))
                    ->required()
//                    ->options(EventTypeEnum::class)
                    ->options(
                        [
                            EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->value => EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->getLabel(
                            ),
                            EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value => EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->getLabel(
                            )
                        ]
                    )
                    ->live()
                    ->hint(fn (Get $get) => $get('type') ? trans('cruds.event.fields.type_helper_' . $get('type')) : ''),
                TextInput::make('title')
                    ->label(trans('cruds.event.fields.title'))
                    ->required()
                    ->maxLength(100)
                    ->columnSpan(2),
                DateTimePicker::make('start_date')
                    ->label(trans('cruds.event.fields.start_date'))
                    ->required()
                    ->hint(trans('global.start_date_helper')),
                DateTimePicker::make('end_date')
                    ->label(trans('cruds.event.fields.end_date'))
                    ->nullable()
                    ->after('start_date')
                    ->hint(trans('global.start_date_helper')),
                TextInput::make('discount_amount')
                    ->label(trans('cruds.event.fields.discount_amount'))
                    ->numeric()
                    ->minValue(0.01)
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->value,
                                EventTypeEnum::FIX_AMOUNT_ONLY->value,
                                EventTypeEnum::FIX_DISCOUNT_ONLY->value
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->value,
                                EventTypeEnum::FIX_AMOUNT_ONLY->value,
                                EventTypeEnum::FIX_DISCOUNT_ONLY->value
                            ]
                        );
                    })
                    ->hint(fn (Get $get) => trans('cruds.event.fields.discount_amount_helper_' . $get('type'))),
                TextInput::make('rebate_trigger_amount')
                    ->label(trans('cruds.event.fields.rebate_trigger_amount'))
                    ->numeric()
                    ->minValue(1)
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y->value,
                                EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y->value,
                                EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
                            ]
                        );
                    })
                    ->hint(fn (Get $get) => trans('cruds.event.fields.rebate_trigger_amount_helper_' . $get('type'))),
                TextInput::make('rebate_get_amount')
                    ->label(trans('cruds.event.fields.rebate_get_amount'))
                    ->numeric()
                    ->minValue(0.1)
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y->value,
                                EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y->value,
                                EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value,
                            ]
                        );
                    })
                    ->hint(fn (Get $get) => trans('cruds.event.fields.rebate_get_amount_helper_' . $get('type'))),
                TextInput::make('gift_trigger_amount')
                    ->label(trans('cruds.event.fields.gift_trigger_amount'))
                    ->numeric()
                    ->minValue(0)
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    })
                    ->hint(trans('cruds.event.fields.gift_trigger_amount_helper')),
                TextInput::make('gift_trigger_quantity')
                    ->label(trans('cruds.event.fields.gift_trigger_quantity'))
                    ->numeric()
                    ->minValue(0)
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    })
                    ->hint(trans('cruds.event.fields.gift_trigger_quantity_helper')),
                Select::make('product_id')
                    ->label(trans('cruds.event.fields.product_id'))
                    ->relationship(name: 'gift', titleAttribute: 'title')
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    })
                    ->required(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                            ]
                        );
                    }),
                Toggle::make('repeatable')
                    ->label(trans('cruds.event.fields.repeatable'))
                    ->visible(function (Get $get) {
                        return in_array(
                            $get('type'),
                            [
                                EventTypeEnum::BUY_A_GET_B_FREE->value,
                                EventTypeEnum::CLAIM_X_REBATE_FOR_EVERY_Y->value,
                            ]
                        );
                    })
                    ->hint(fn (Get $get) => trans('cruds.event.fields.repeatable_helper_' . $get('type')))
                    ->inline(false),
                Toggle::make('active')
                    ->label(trans('global.active'))
                    ->required()
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $canUpdateEvent = (bool) ($user?->can('Update:Event'));
        $isSuperAdmin = (bool) ($user?->is_super_admin);

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')
                    ->label(trans('cruds.event.fields.title'))
                    ->searchable(),
                TextColumn::make('type')
                    ->label(trans('cruds.event.fields.type'))
                    ->badge(),
                TextColumn::make('start_date')
                    ->label(trans('cruds.event.fields.start_date'))
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(trans('cruds.event.fields.end_date'))
                    ->sortable(),
                ToggleColumn::make('active')
                    ->label(trans('global.active'))
                    ->state(function (Event $record): bool {
                        return $record->active === ActiveEnum::TRUE;
                    })
                    ->disabled(fn (): bool => ! $canUpdateEvent),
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
            ->defaultSort('sort', 'asc')
            ->reorderable('sort')
            ->filters([
                TernaryFilter::make('active')
                    ->label(trans('global.active'))
                    ->default(),
                TrashedFilter::make()
                    ->visible($isSuperAdmin),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('addOrRemoveProd')
                    ->label(
                        fn (Event $record) => trans('cruds.category.addOrRemoveProd')
                            . '(' . $record->products()->count() . ')'
                    )
                    ->action(function (Event $record) {
                        Session::put('eventId', $record->id);
                        Session::put('previousUrl', url()->previous());
                        return redirect(BindEventProduct::getUrl());
                    }),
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
            'index'  => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit'   => EditEvent::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Event> $query */
        $query = parent::getEloquentQuery();

        return $query;
        //            ->withoutGlobalScopes([
        //                SoftDeletingScope::class,
        //            ]);
    }
}
