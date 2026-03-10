<?php

namespace App\View\Composers;

use App\Models\Company;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\SchemaOrg\Schema;

class WebsiteComposer
{
    public function compose(View $view): void
    {
        if (Str::contains(url()->current(), 'jenny-clinic')) {
            $companySlug = 'jenny-lei';
        } else {
            $parsedUrl = parse_url(url()->current());
            $host = is_array($parsedUrl) ? ($parsedUrl['host'] ?? '') : '';
            $hostParts = $host === '' ? [] : explode('.', $host);
            $companySlug = $hostParts[0] ?? 'platform';
        }

        $companyModel = Company::query()
            ->where('slug', $companySlug)->first();
        $ldjson = null;
        if ($companyModel?->slug) {
            if ($companyModel->slug === 'jenny-lei') {
                $ldjson = Schema::organization()
                    ->address(
                        Schema::postalAddress()
                            ->streetAddress($companyModel->address ?? '')
                    )
                    ->name($companyModel->name)
                    ->url('https://jenny-clinic.com')
                    ->telephone($companyModel->telephone ?? '');
                //                $ldjson = Schema::breadcrumbList()
                //                    ->itemListElement([
                //                        \Spatie\SchemaOrg\Schema::ListItem()
                //                            ->position(1)
                //                            ->name('團隊成員')
                //                            ->item(
                //                                \Spatie\SchemaOrg\Schema::Thing()
                //                                    ->setProperty('@id', 'https://jenny-clinic.com/c/team')
                //                            ),
                //                        \Spatie\SchemaOrg\Schema::ListItem()
                //                            ->position(2)
                //                            ->name('慢病體重管理')
                //                            ->item(
                //                                \Spatie\SchemaOrg\Schema::Thing()
                //                                    ->setProperty('@id', 'https://jenny-clinic.com/c/news/category/3/team/1')
                //                            ),
                //                        \Spatie\SchemaOrg\Schema::ListItem()
                //                            ->position(3)
                //                            ->name('身心科')
                //                            ->item(
                //                                \Spatie\SchemaOrg\Schema::Thing()
                //                                    ->setProperty('@id', 'https://jenny-clinic.com/c/news/category/3/team/2')
                //                            ),
                //                    ])->script();
            } else {
                $ldjson = Schema::organization()
                    ->address(
                        Schema::postalAddress()
                            ->streetAddress($companyModel->address ?? '')
                    )
                    ->name($companyModel->name)
                    ->url('https://' . $companyModel->slug . '.' . config('project.subdomain'))
                    ->telephone($companyModel->telephone ?? '');
            }
        }

        $view->with('aitehubName', Company::query()->where('slug', 'aitehub')->first('name')?->name);
        $view->with('companyName', $companyModel?->name);

        $companySlug = $companyModel ? $companyModel->slug : 'platform';
        $view->with('company', $companySlug);
        $view->with('latestNewsCategoryId', $companyModel?->newsCategory?->where('name', '最新消息')->first()?->getKey());
        $view->with('ldjson', $ldjson);
    }
}
