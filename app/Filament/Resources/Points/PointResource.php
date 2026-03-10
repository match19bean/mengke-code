<?php

namespace App\Filament\Resources\Points;

use App\Enums\PointTypeEnum;
use App\Filament\Resources\Points\Pages\CreatePoint;
use App\Filament\Resources\Points\Pages\EditPoint;
use App\Filament\Resources\Points\Pages\ListPoints;
use App\Models\Point;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PointResource extends Resource
{
    protected static ?string $model = Point::class;

    protected static string | \BackedEnum | null $navigationIcon = 'fluentui-credit-card-person-20-o';

    protected static string | \UnitEnum | null $navigationGroup = '廣告與行銷';

    protected static ?int $navigationSort = 5;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->is_platform_staff && $user->can('ViewAny:Point');
    }

    public static function getModelLabel(): string
    {
        return trans('cruds.point.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.point.title');
    }

    public static function form(Schema $schema): Schema
    {
        $prefixText = '人工：';
        return $schema
            ->components([
                Hidden::make('pointable_type')->default(User::class),
                Hidden::make('pointable_id')->default(auth()->id()),
                Select::make('type')
                    ->label(trans('cruds.point.fields.type'))
                    ->required()
                    ->options([PointTypeEnum::GIFT->value => PointTypeEnum::GIFT->getLabel(), PointTypeEnum::REDEEM->value => PointTypeEnum::REDEEM->getLabel()]),
                Select::make('user_id')
                    ->label(trans('cruds.point.fields.user_id'))
                    ->relationship('user', 'email')
                    ->searchable()
                    ->required(),
                TextInput::make('points')
                    ->label(trans('cruds.point.fields.points'))
                    ->required()
                    ->minValue(1)
                    ->numeric(),
                TextInput::make('notes')
                    ->label(trans('cruds.point.fields.notes'))
                    ->prefix("$prefixText")
                    ->maxLength(255)
                    ->default(null)
                    // 表單載入（create/edit 都會跑）：把資料庫中的「$prefixText」拿掉再顯示
                    ->afterStateHydrated(function (TextInput $component, $state) use ($prefixText) {
                        $component->state(preg_replace('/^' . $prefixText. '/u', '', (string) $state));
                    })
                    // 寫入資料庫前處理：create 時加上前綴；edit 時移除前綴
                    ->dehydrateStateUsing(function ($state, ?Model $record, string $operation) use ($prefixText) {
                        $base = preg_replace('/^' . $prefixText . '/u', '', (string) $state);

                        // 空值就回傳 null，避免存成「手動：」
                        if (blank($base)) {
                            return null;
                        }

                        return $operation === 'create'
                            ? $prefixText . $base   // 新增：連同前綴一起存
                            : $base;            // 編輯：存純文字（移除前綴）
                    })
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->label(trans('cruds.point.fields.type'))
                    ->badge(),
                TextColumn::make('user.email')
                    ->label(trans('cruds.point.fields.user_id'))
                    ->searchable()
                    ->url(function (Point $record): string {
                        $email = $record->user?->email;

                        return $email
                            ? route('filament.admin.resources.users.index') . '?search=' . $email
                            : route('filament.admin.resources.users.index');
                    })
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary'),
                TextColumn::make('points')
                    ->label(trans('cruds.point.fields.points'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label(trans('cruds.point.fields.notes'))
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label(trans('global.created_at'))
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('createdUser.name')
                    ->label(trans('global.created_by'))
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
            ->defaultSort('created_at', 'desc')
            ->recordUrl(
                fn (Model $record): ?string => null,
            )
            ->filters([
                SelectFilter::make('type')
                ->label(trans('cruds.point.fields.type'))
                ->options(PointTypeEnum::class)
                ->multiple(),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')
                            ->label(trans('global.created_at') . trans('global.date_from'))
                            ->required()
                            ->default(null),
                        DatePicker::make('until')
                            ->label(trans('global.created_at') .trans('global.date_until'))
                            ->required()
                            ->default(now()),
                    ])
                    ->columns(2)
                    ->columnSpan(2)
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $data['from']),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $data['until']),
                            );
                    })
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
//                Tables\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
//                    Tables\Actions\DeleteBulkAction::make(),
//                    Tables\Actions\ForceDeleteBulkAction::make(),
//                    Tables\Actions\RestoreBulkAction::make(),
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
            'index'  => ListPoints::route('/'),
            'create' => CreatePoint::route('/create'),
            'edit'   => EditPoint::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Point>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Point> $query */
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        return $query;
    }
}
