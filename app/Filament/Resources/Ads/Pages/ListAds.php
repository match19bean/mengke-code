<?php

namespace App\Filament\Resources\Ads\Pages;

use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\ActiveEnum;
use App\Enums\AdAreaEnum;
use App\Filament\Resources\Ads\AdResource;
use App\Models\Ad;
use Filament\Resources\Pages\ListRecords;

class ListAds extends ListRecords
{
    protected static string $resource = AdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $models = Ad::query()->where('active', ActiveEnum::TRUE)
            ->whereNull('deleted_at');

        $tabs = [
            'all' => Tab::make(trans('global.all') . trans('global.active'))
                ->badge($models->count()),
        ];

        foreach (AdAreaEnum::cases() as $case) {
            $tabs[$case->getLabel()] = Tab::make($case->getLabel())
                ->badge($models->clone()->where('area', $case)->count())
                ->modifyQueryUsing(function ($query) use ($case) {
                    return $query->where('area', $case->value);
                });
        }

        return $tabs;
    }
}
