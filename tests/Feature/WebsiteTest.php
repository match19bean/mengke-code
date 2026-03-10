<?php

use App\Models\Company;
use App\Models\News;
use App\Models\NewsCategory;

dataset('websiteCompanies', [
    'aitehub' => (object) [
        'slug'         => 'aitehub',
        'hasTeamPage'  => false,
        'hasNewsList'  => false,
        'newsCategory' => null,
        'hasNewsView'  => false,
    ],
    'jenny-lei' => (object) [
        'slug'         => 'jenny-lei',
        'hasTeamPage'  => true,
        'hasNewsList'  => true,
        'newsCategory' => '最新消息',
        'hasNewsView'  => true,
    ],
    'yunwu' => (object) [
        'slug'         => 'yunwu',
        'hasTeamPage'  => false,
        'hasNewsList'  => true,
        'newsCategory' => '活動講座',
        'hasNewsView'  => true,
    ],
]);

function websiteUrl(string $company, string $path = ''): string
{
    $base = sprintf('http://%s.%s', $company, config('project.subdomain'));

    return $path === ''
        ? $base
        : $base . '/' . ltrim($path, '/');
}

it('公司首頁會正確回傳頁面', function (object $company) {
    $response = $this->get(websiteUrl($company->slug));

    $response
        ->assertOk()
        ->assertViewIs('components.' . $company->slug . '.main')
        ->assertViewHas('company', $company->slug);
})->with('websiteCompanies');

it('團隊頁依公司設定顯示或導回首頁', function (object $company) {
    $response = $this->get(websiteUrl($company->slug, 'team'));

    if ($company->hasTeamPage) {
        $response
            ->assertOk()
            ->assertViewIs('components.' . $company->slug . '.team-lists');
    } else {
        $response->assertRedirectToRoute('home');
    }
})->with('websiteCompanies');

it('最新消息列表依公司設定顯示或導回首頁', function (object $company) {
    $response = $this->get(websiteUrl($company->slug, 'news'));

    if ($company->hasNewsList) {
        $response
            ->assertOk()
            ->assertViewIs('components.' . $company->slug . '.news-lists');
    } else {
        $response->assertRedirectToRoute('home');
    }
})->with('websiteCompanies');

it('最新消息內容頁依公司設定顯示或導回首頁', function (object $company) {
    $companyModel = Company::query()
        ->where('slug', $company->slug)
        ->firstOrFail();

    $newsId = 1;

    if ($company->hasNewsView) {
        $category = NewsCategory::query()
            ->where('company_id', $companyModel->id)
            ->where('name', $company->newsCategory)
            ->firstOrFail();

        $newsId = News::factory()
            ->company($companyModel->id)
            ->newsCategory($category->id)
            ->create()
            ->getKey();
    }

    $response = $this->get(websiteUrl($company->slug, 'news/' . $newsId));

    if ($company->hasNewsView) {
        $response
            ->assertOk()
            ->assertViewIs('components.' . $company->slug . '.news');
    } else {
        $response->assertRedirectToRoute('home');
    }
})->with('websiteCompanies');
