<?php

namespace App\Filament\Resources\SubscriptionPlan\Pages;

use App\Filament\Resources\SubscriptionPlan\SubscriptionPlanResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSubscriptionPlans extends ManageRecords
{
    protected static string $resource = SubscriptionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
