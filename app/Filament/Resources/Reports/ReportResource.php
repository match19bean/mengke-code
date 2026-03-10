<?php

namespace App\Filament\Resources\Reports;

use App\Enums\ReportStatusEnum;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-arrow-down';
    protected static string | \UnitEnum | null $navigationGroup = '全站管理';
    protected static ?string $navigationLabel = '我的報表';
    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can_access_e_c && $user->can('ViewAny:Report');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(static::tableQuery())
            ->heading('報表檔案僅保留24小時，超過期限請重新製作報表')
            ->description('每5秒鐘自動更新狀態')
            ->poll('5s')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('type')
                    ->label('報表類型')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('params')
                    ->label('條件')
                    ->state(function (Report $report): string {
                        $params = $report->params;

                        if (! is_array($params)) {
                            return '';
                        }

                        $dateFrom = $params['date_from'] ?? null;
                        $dateTo = $params['date_to'] ?? null;

                        if (! $dateFrom && ! $dateTo) {
                            return '';
                        }

                        return '資料期間:' . ($dateFrom ?: '') . '~' . ($dateTo ?: '');
                    })
                    ->wrap(),

                TextColumn::make('count')
                    ->label('筆數')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('狀態')
                    ->badge()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('建立時間')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->since(),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options(ReportStatusEnum::class),
                SelectFilter::make('type')
                    ->label('報表類型')
                    ->options(fn () => Report::query()
                        ->select('type')
                        ->distinct()
                        ->pluck('type', 'type')
                        ->toArray()),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('下載')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(function (Report $report): bool {
                        if ($report->status !== ReportStatusEnum::FINISHED || ! $report->file_path) {
                            return false;
                        }

                        return (bool) $report->finished_at?->addDay()->gte(now());
                    })
                    ->url(fn (Report $r) => route('platform.reports.download', $r))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                // 這裡暫不提供批次操作
            ]);
    }

    /**
     * @return Builder<Report>
     */
    public static function tableQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user) {
            return Report::query()->whereRaw('1 = 0');
        }

        // 若需要管理員看到全部，可改用權限判斷
        if ($user->is_platform_staff) {
            return Report::query()->latest();
        }

        return Report::query()
            ->where('user_id', $user->id)
            ->latest();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return '報表';
    }

    public static function getPluralModelLabel(): string
    {
        return '報表';
    }
}
