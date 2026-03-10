<?php

namespace App\Filament\Resources\Events\Pages;

use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use App\Enums\ActiveEnum;
use App\Enums\EventTypeEnum;
use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Resources\Pages\ListRecords;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $models = Event::query()->withoutGlobalScopes()->where('active', ActiveEnum::TRUE)
            ->whereNull('deleted_at');

        $tabs = [
            'all' => Tab::make(trans('global.all'). trans('global.active'))
                ->badge($models->count()),
        ];

        foreach (EventTypeEnum::cases() as $type) {
            if (in_array($type->value, [EventTypeEnum::BUY_X_GET_Y_PERCENT_OFF_ONLY->value, EventTypeEnum::FIX_DISCOUNT_APPLY_ONCE->value])) {
                $tabs[$type->getLabel()] = Tab::make($type->getLabel())
                    ->badge($models->clone()->where('type', $type)->count())
//                ->badgeColor($status->color())
                    ->modifyQueryUsing(function ($query) use ($type) {
                        return $query->where('type', $type->value);
                    });
            }
        }

        return $tabs;
    }
}
