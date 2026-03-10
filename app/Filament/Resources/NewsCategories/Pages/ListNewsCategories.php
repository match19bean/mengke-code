<?php

namespace App\Filament\Resources\NewsCategories\Pages;

use App\Enums\CompanyTypeEnum;
use App\Filament\Resources\NewsCategories\NewsCategoryResource;
use App\Models\Company;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListNewsCategories extends ListRecords
{
    protected static string $resource = NewsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $companies = Company::query()
            ->select('id', 'name')
            ->where('type', CompanyTypeEnum::WEBSITE)
            ->orWhere('slug', 'unlocking')
            ->valid()->get();

        $models = static::getResource()::getEloquentQuery();

        $tabs = [];

        foreach ($companies as $company) {
            $tabs[$company->id] = Tab::make($company->name)
                ->badge($models->clone()->where('company_id', $company->id)
                    ->count())
                ->modifyQueryUsing(function ($query) use ($company) {
                    return $query->where('company_id', $company->id);
                });
        }

        return $tabs;
    }
}
