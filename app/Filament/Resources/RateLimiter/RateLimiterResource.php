<?php

namespace App\Filament\Resources\RateLimiter;

use App\Models\User;
use App\Services\RateLimiterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class RateLimiterResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldExclamation;

    protected static string|\UnitEnum|null $navigationGroup = '全站管理';

    protected static ?int $navigationSort = 99;

    public static function getModelLabel(): string
    {
        return 'IP 鎖定管理';
    }

    public static function getNavigationLabel(): string
    {
        return 'IP 鎖定管理';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(fn (): Collection => app(RateLimiterService::class)->getLockedIps()->keyBy('key'))
            ->recordAction(null)
            ->recordUrl(null)
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('嘗試登入的帳號')
                    ->searchable()
                    ->copyable()
                    ->icon(Heroicon::User)
                    ->iconColor('primary')
                    ->weight('bold')
                    ->placeholder('未知'),

                Tables\Columns\TextColumn::make('ip')
                    ->label('IP 位址')
                    ->searchable()
                    ->copyable()
                    ->icon(Heroicon::GlobeAlt)
                    ->iconColor('danger')
                    ->placeholder('未知'),

                Tables\Columns\TextColumn::make('failed_at')
                    ->label('最後失敗時間')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('attempts')
                    ->label('失敗次數')
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn ($state, array $record) => "{$state} / {$record['max_attempts']}"),

                Tables\Columns\TextColumn::make('locked_until')
                    ->label('鎖定至')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),

                Tables\Columns\TextColumn::make('available_in')
                    ->label('剩餘時間')
                    ->formatStateUsing(fn ($state) => self::formatDuration($state))
                    ->badge()
                    ->color('warning'),
            ])
            ->recordActions([
                Action::make('unlock')
                    ->label('解鎖')
                    ->icon(Heroicon::LockOpen)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('確認解鎖')
                    ->modalDescription(fn (array $record) => "確定要解鎖 IP {$record['ip']} (帳號: {$record['email']}) 嗎？")
                    ->modalSubmitActionLabel('確認解鎖')
                    ->action(function (array $record) {
                        $service = app(RateLimiterService::class);
                        $service->unlockIp($record['key']);

                        Notification::make()
                            ->success()
                            ->title('解鎖成功')
                            ->body("IP {$record['ip']} (帳號: {$record['email']}) 已解鎖")
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('unlock_selected')
                    ->label('批次解鎖')
                    ->icon(Heroicon::LockOpen)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('批次解鎖')
                    ->modalDescription('確定要解鎖所選的 IP 嗎？')
                    ->modalSubmitActionLabel('確認解鎖')
                    ->action(function (Collection $records) {
                        $service = app(RateLimiterService::class);
                        $keys = $records->pluck('key')->toArray();
                        $count = $service->unlockMultiple($keys);

                        Notification::make()
                            ->success()
                            ->title('批次解鎖完成')
                            ->body("已解鎖 {$count} 個 IP")
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('目前沒有被鎖定的 IP')
            ->emptyStateDescription('當有 IP 登入失敗超過限制次數時，會顯示在這裡')
            ->emptyStateIcon(Heroicon::ShieldCheck)
            ->defaultSort('locked_until', 'desc')
            ->poll('30s');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return User::query()->whereRaw('1 = 0');
    }

    protected static function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} 秒";
        }

        $minutes = floor($seconds / 60);
        $hours = floor($minutes / 60);
        $days = floor($hours / 24);

        if ($days > 0) {
            $hours = $hours % 24;

            return "{$days} 天 {$hours} 小時";
        }

        if ($hours > 0) {
            $minutes = $minutes % 60;

            return "{$hours} 小時 {$minutes} 分";
        }

        return "{$minutes} 分鐘";
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRateLimiters::route('/'),
        ];
    }
}
