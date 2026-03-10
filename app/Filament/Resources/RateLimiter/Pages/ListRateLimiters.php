<?php

namespace App\Filament\Resources\RateLimiter\Pages;

use App\Filament\Resources\RateLimiter\RateLimiterResource;
use App\Services\RateLimiterService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRateLimiters extends ListRecords
{
    protected static string $resource = RateLimiterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('unlock_by_email')
                ->label('依帳號解鎖')
                ->icon(Heroicon::MagnifyingGlass)
                ->color('primary')
                ->form([
                    Forms\Components\TextInput::make('email')
                        ->label('Email 帳號')
                        ->email()
                        ->required()
                        ->placeholder('user@example.com')
                        ->helperText('輸入被鎖定的帳號 Email，系統將解鎖所有對應的 IP'),
                ])
                ->action(function (array $data) {
                    $service = app(RateLimiterService::class);
                    $count = $service->unlockByEmail($data['email']);

                    if ($count > 0) {
                        Notification::make()
                            ->success()
                            ->title('解鎖成功')
                            ->body("已解鎖帳號 {$data['email']} 對應的 {$count} 個 IP")
                            ->send();
                    } else {
                        Notification::make()
                            ->warning()
                            ->title('找不到鎖定記錄')
                            ->body("帳號 {$data['email']} 目前沒有被鎖定的 IP")
                            ->send();
                    }
                })
                ->after(fn () => $this->dispatch('$refresh')),

            Actions\Action::make('refresh')
                ->label('重新整理')
                ->icon(Heroicon::ArrowPath)
                ->color('gray')
                ->action(fn () => $this->dispatch('$refresh')),
        ];
    }
}
