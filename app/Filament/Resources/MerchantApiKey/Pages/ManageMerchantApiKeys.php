<?php

namespace App\Filament\Resources\MerchantApiKey\Pages;

use App\Filament\Resources\MerchantApiKey\MerchantApiKeyResource;
use App\Models\MerchantApiKey;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class ManageMerchantApiKeys extends ManageRecords
{
    protected static string $resource = MerchantApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        $issuedSecretKey = null;

        return [
            Actions\CreateAction::make()
                ->using(function (array $data, string $model) use (&$issuedSecretKey): Model {
                    $issuedSecretKey = MerchantApiKey::generateSecretKey();
                    $data['secret_key_hash'] = Hash::make($issuedSecretKey);

                    /** @var Model $record */
                    $record = $model::query()->create($data);

                    return $record;
                })
                ->after(function () use (&$issuedSecretKey): void {
                    if (! is_string($issuedSecretKey) || $issuedSecretKey === '') {
                        return;
                    }

                    Notification::make()
                        ->warning()
                        ->title('Secret Key 已產生（僅顯示一次）')
                        ->body("請立即保存：{$issuedSecretKey}")
                        ->persistent()
                        ->send();

                    $issuedSecretKey = null;
                }),
        ];
    }
}
