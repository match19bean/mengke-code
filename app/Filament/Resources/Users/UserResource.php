<?php

namespace App\Filament\Resources\Users;

use App\Enums\ActiveEnum;
use App\Enums\RolesEnum;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Role;
use App\Models\User;
use App\Services\Points\PointService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use STS\FilamentImpersonate\Actions\Impersonate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user';

    protected static string | \UnitEnum | null $navigationGroup = '帳號管理';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return trans('cruds.user.title');
    }

    public static function getNavigationLabel(): string
    {
        return trans('cruds.user.title');
    }

    public static function form(Schema $schema): Schema
    {
        $authUser = auth()->user();

        if (! $authUser instanceof User) {
            throw new RuntimeException('Authenticated user instance required.');
        }

        $userRoleId = (int) optional($authUser->roles->first())->id;
        return $schema
            ->components([
                Select::make('company_id')
                    ->required()
                    ->relationship(name: 'company', titleAttribute: 'name')
                    ->label(trans('cruds.company.title'))
                    ->visible($authUser->is_platform_staff)
                    ->default($authUser->company_id)
                    ->preload()
                    ->columnSpan(2),
                TextInput::make('name')
                    ->label(trans('cruds.user.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(trans('cruds.user.fields.email'))
                    ->required()
                    ->email()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('password')
                    ->label(trans('cruds.user.fields.password'))
                    ->required(fn (string $context): bool => $context === 'create')
                    ->password()
                    ->minLength(8)
                    ->revealable()
                    ->autocomplete(false)
                    ->dehydrated(fn ($state) => filled($state)),
                TextInput::make('password_confirmation')
                    ->label(trans('cruds.user.fields.password_confirmation_helper'))
//                    ->requiredWith('password')
                    ->required(fn (Get $get): bool => filled($get('password')))
                    ->same('password')
                    ->password()
                    ->revealable()
                    ->dehydrated(false),
                Select::make('roles')
                    ->label(trans('cruds.role.title'))
                    ->required()
                    ->multiple()
                    ->minItems(1)
                    ->maxItems(1)
                    ->relationship('roles', 'name')
                    ->searchable(false)
                    ->preload()
                    ->options(function () use ($userRoleId) {
                        return Role::query()->orderBy('id')
                            ->where('id', '>=', $userRoleId)
                            ->pluck('name', 'id')->toArray();
                    })
                    ->in(function () use ($userRoleId) {
                        return Role::query()->orderBy('id')
                            ->where('id', '>=', $userRoleId)
                            ->pluck('id')->toArray();
                    }),
                DateTimePicker::make('email_verified_at')
                    ->label(trans('cruds.user.fields.email_verified_at'))
                    ->default(now())
                    ->visible($authUser->is_super_admin),
                Hidden::make('email_verified_at')
                    ->default(now())
                    ->visible(! $authUser->is_super_admin),
                Toggle::make('active')
                    ->label(trans('cruds.user.fields.active'))
                    ->inline(false)
                    ->default(true)
                    ->onIcon('heroicon-m-bolt')
                    ->offIcon('heroicon-m-user')
            ]);
    }

    public static function table(Table $table): Table
    {
        $authUser = auth()->user();

        if (! $authUser instanceof User) {
            throw new RuntimeException('Authenticated user instance required.');
        }

        $userRoleId = (int) optional($authUser->roles->first())->id;

        return $table
            ->columns([
                TextColumn::make('id')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('avatar')
                    ->label(trans('cruds.user.fields.avatar'))
                    ->getStateUsing(function ($record) {
                        $url = $record->getFirstMediaUrl('avatars');
                        $imageUrl = !empty($url) ? $url : '/assets/img/celebrities/blank.png';
                        return "<img src='{$imageUrl}' class='rounded-full border-gray-300 shadow-md w-12 h-12' alt='Avatar'>";
                    })
                    ->hiddenOn(ListUsers::class)
                    ->alignCenter()->html(),
                TextColumn::make('name')
                    ->label(trans('cruds.user.fields.name'))
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label(trans('cruds.role.title'))
                    ->visible($authUser->is_super_admin),
                TextColumn::make('company.name')
                    ->label(trans('cruds.company.title'))
                    ->visible($authUser->is_super_admin),
                TextColumn::make('email')
                    ->label(trans('cruds.user.fields.email'))
                    ->searchable(),
                TextColumn::make('birth_month')
                    ->label(trans('cruds.user.fields.birth_month')),
                TextColumn::make('buy_points')
                    ->label(trans('cruds.user.fields.buy_points'))
                    ->url(fn (User $record): string => route('filament.admin.resources.points.index') . '?search=' . $record->email)
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary'),
                TextColumn::make('gift_points')
                    ->label(trans('cruds.user.fields.gift_points'))
                    ->url(fn (User $record): string => route('filament.admin.resources.points.index') . '?search=' . $record->email)
                    ->extraAttributes(['class' => 'underline'])
                    ->icon('heroicon-o-link')
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary'),
                TextColumn::make('created_at')
                    ->label(trans('cruds.user.fields.created_at')),
                ToggleColumn::make('active')
                    ->label(trans('cruds.user.fields.active'))
                    ->disabled(fn (): bool => ! $authUser->can('Update:User')),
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
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('roles')
                    ->label(trans('cruds.role.title'))
                    ->relationship(
                        'roles',
                        'name',
                        fn (Builder $query) => $query->where('id', '>=', $userRoleId)
                            ->orderBy('id', 'asc')
                    )
                    ->preload(),
                SelectFilter::make('active')
                    ->label(trans('global.active'))
                    ->options(ActiveEnum::class)
                    ->default(ActiveEnum::TRUE),
                SelectFilter::make('birth_month')
                    ->label(trans('cruds.user.fields.birth_month'))
                    ->options(function (): array {
                        $months = [];
                        for ($i = 1;  $i <= 12; $i++) {
                            $months[$i] = $i;
                        }
                        return $months;
                    }),
                TrashedFilter::make()
                    ->visible($authUser->is_super_admin),
            ])
            ->recordActions(
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    //由 User canImpersonate() 控制是否顯示
                    Impersonate::make()
                        ->label('模擬權限')
                        ->grouped()
                        ->redirectTo(fn () => $authUser->hasRole('會員') ? '/' : '/admin'),
                    Action::make('更新點數')
                        ->requiresConfirmation()
                        ->icon('uni-sync-o')
                        ->action(function (User $user): void {
                            $currentUser = auth()->user();
                            if (! $currentUser instanceof User) {
                                throw new RuntimeException('Authenticated user instance required.');
                            }

                            $pointService = new PointService(model: $user, user: $user);
                            $pointService->recalculateUserPoints();
                            Notification::make()
                                ->title('更新完成')
                                ->success()
                                ->send();
                        })->hidden(function () use ($authUser) {
                            return ! $authUser->is_super_admin;
                        }),
                    Action::make('清空全部已購買')
                        ->requiresConfirmation()
                        ->icon('heroicon-o-trash')
                        ->defaultColor('danger')
                        ->action(function (User $record): void {
                            $record->products()->detach();
                            //清空會員資料快取
                            Cache::forget('account_stats_' . $record->id);
                            Notification::make()
                                ->title('清空完成')
                                ->success()
                                ->send();
                        })->hidden(function (User $record) use ($authUser) {
                            return ! $authUser->is_platform_staff || $authUser->getKey() !== $record->getKey();
                        }),
                    Action::make('resetMfa')
                        ->label('清除 MFA')
                        ->requiresConfirmation()
                        ->defaultColor('danger')
                        ->icon('heroicon-o-trash')
                        ->visible(function (User $record): bool {
                            $authUser = auth()->user();

                            return $authUser?->hasRole(RolesEnum::SUPER_ADMIN->value) === true
                                && filled($record->getAppAuthenticationSecret());
                        })
                        ->action(function (User $record): void {
                            $record->saveAppAuthenticationSecret(null);
                            $record->saveAppAuthenticationRecoveryCodes(null);
                        }),
//                    Tables\Actions\Action::make('清空課程購買')
//                        ->icon('heroicon-o-trash')
//                        ->requiresConfirmation()
//                        ->action(function (User $record): void {
//                            $record->purchased()
//                                ->where('purchasable_type', 'App\Models\Course')->delete();
//                            //清空會員資料快取
//                            Cache::forget('"account_stats_' . $record->id);
//                            Notification::make()
//                                ->title('清空完成')
//                                ->success()
//                                ->send();
//                        })->hidden(function ($record) {
//                            return  !auth()->user()->is_platform_staff || auth()->id() !== $record->id;
//                        }),
                ])
            )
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
            'index'  => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit'   => EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<User> $builder */
        $builder = parent::getEloquentQuery()
//            ->withoutGlobalScopes([
//                SoftDeletingScope::class,
//            ])
            ->with('roles');

        $user = auth()->user();

        if (! $user) {
            return $builder->whereRaw('1 = 0');
        }

        if (! $user->is_platform_staff) {
            $builder->where('company_id', $user->company_id);
        }

        return $builder;
    }
}
