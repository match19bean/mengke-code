<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\News;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-sitemap';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate the sitemap.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        //Google 支援所有格式的標準 Sitemap 通訊協定，但目前不支援在 Sitemap 中使用 <priority> 屬性。
        $companies = Company::query()->select('id', 'slug')->get();
        $now = now();
        foreach ($companies as $company) {
            if ($company->slug === 'jenny-lei') {
                $homeUrl = 'https://jenny-clinic.com';
                $itemUrlPrefix = $homeUrl . '/c/news/';
            } elseif ($company->slug === 'yunwu') {
                $homeUrl = 'https://yunwu.org.tw';
                $itemUrlPrefix = $homeUrl . '/y/news/';
            } elseif ($company->slug === 'aitehub') {
                $homeUrl = 'https://aitehub.com';
                $itemUrlPrefix = $homeUrl . '/a/news/';
            } else {
                $homeUrl = 'https://' . $company->slug . '.' . config('project.subdomain');
                $itemUrlPrefix = $homeUrl . '/news/';
            }
            $sitemap = Sitemap::create();
            $sitemap->add(
                Url::create('/')
                    ->setUrl($homeUrl)
                    ->setLastModificationDate($now)
            );
            foreach (News::query()->where('company_id', $company->id)->valid()->get(['id', 'updated_at']) as $news) {
                $sitemap->add(
                    Url::create('/')
                        ->setUrl($itemUrlPrefix . $news->id)
                        ->setLastModificationDate($now)
                );
            }
            $sitemap->writeToFile(public_path($company->slug . '-sitemap.xml'));
        }

        $this->info('sitemap generated success');
    }
}
