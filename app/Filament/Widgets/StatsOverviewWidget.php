<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatusEnum;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return '平台統計';
    }

    protected function getDescription(): ?string
    {
        return '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        return [];
    }
    protected function getStats(): array
    {
        $reportEndMonth = now()->endOfMonth();
        $reportEndMonthString = $reportEndMonth->format('Y-m');
        $reportLastTwoMonthString = $reportEndMonth->copy()->subMonth()->format('Y-m');
        $reportStartMonth = now()->subMonths(5)->startOfMonth();

        $userStatistics = User::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as date, count(*) AS count")
            ->whereBetween('created_at', [$reportStartMonth, $reportEndMonth])
            ->role('會員')
            ->orderBy('date')
            ->groupByRaw("date")
            ->get()->pluck('count', 'date')->toArray();
        $orderStatistics = Order::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as date, count(*) AS count")
            ->whereBetween('created_at', [$reportStartMonth, $reportEndMonth])
            ->where('status', OrderStatusEnum::COMPLETE)
            ->orderBy('date')
            ->groupByRaw("date")
            ->get()->pluck('count', 'date')->toArray();
        $yearMonthRange = [];
        for ($start = $reportStartMonth->copy();$start->lte($reportEndMonth); $start = $start->addMonth()) {
            $yearMonthRange[] = $start->format('Y-m');
        }
        foreach ($yearMonthRange as $month) {
            if (!isset($userStatistics[$month])) {
                $userStatistics[$month] = 0;
            }
            if (!isset($orderStatistics[$month])) {
                $orderStatistics[$month] = 0;
            }
        }
        ksort($userStatistics);
        ksort($orderStatistics);
        //成長率：本期數值減上期數值，再除以上期數值
        $userGrowthRate = ($userStatistics[$reportLastTwoMonthString] > 0)
            ? round(($userStatistics[$reportEndMonthString] - $userStatistics[$reportLastTwoMonthString]) / $userStatistics[$reportLastTwoMonthString] * 100)
            : (($userStatistics[$reportEndMonthString] > 0) ? $userStatistics[$reportEndMonthString] * 100 : 0);
        $orderGrowthRate = ($orderStatistics[$reportLastTwoMonthString] > 0)
            ? round(($orderStatistics[$reportEndMonthString] - $orderStatistics[$reportLastTwoMonthString]) / $orderStatistics[$reportLastTwoMonthString] * 100)
            : (($orderStatistics[$reportEndMonthString] > 0) ? $orderStatistics[$reportEndMonthString] * 100 : 0);

        $iconPrefix = 'heroicon-m-arrow-trending-';
        $defaultTend = 'down';
        $userColor = $orderColor = 'warning';
        if ($userGrowthRate > 0) {
            $defaultTend = 'up';
            $userColor = 'success';
        }
        $userIcon = $iconPrefix . $defaultTend;
        $defaultTend = 'down';
        if ($orderGrowthRate > 0) {
            $defaultTend = 'up';
            $userColor = 'success';
        }
        $orderIcon = $iconPrefix . $defaultTend;

        return [
            Stat::make('本月完成訂單', $orderStatistics[$reportEndMonthString])
                ->description($orderGrowthRate . '%')
                ->descriptionIcon($orderIcon)
                ->chart($orderStatistics)
                ->color($userColor),
            Stat::make('本月新增客戶', $userStatistics[$reportEndMonthString])
                ->description($userGrowthRate . '%')
                ->descriptionIcon($userIcon)
                ->chart($userStatistics)
                ->color($orderColor),
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        return $user->is_super_admin || $user->is_platform_admin;
    }
}
