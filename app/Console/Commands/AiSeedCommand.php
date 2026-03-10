<?php

namespace App\Console\Commands;

use App\Services\AiContent\AiContentService;
use App\Services\AiContent\Contracts\AiSeederInterface;
use App\Services\AiContent\Seeders\NewsAiSeeder;
use App\Services\AiContent\Seeders\SerialAiSeeder;
use Illuminate\Console\Command;

class AiSeedCommand extends Command
{
    protected $signature = 'ai:seed
                            {model : 要生成的 Model 類型 (news, serial)}
                            {--count=1 : 生成數量}
                            {--company= : 公司名稱或 slug}
                            {--category= : 類別名稱}
                            {--type= : Serial 類型 (section/serial)}
                            {--author= : 作者名稱}
                            {--chapters=3 : 每個 Serial 的章節數量}
                            {--units=5 : 每個章節的單元數量}
                            {--youtube= : YouTube 影片 URL（可用逗號分隔）}
                            {--post-image : Post 內容使用 AI 產圖}
                            {--default-image : 使用預設圖片，不透過 AI 產圖}';

    protected $description = '使用 AI 生成測試資料';

    /**
     * @var array<string, class-string<AiSeederInterface>>
     */
    private array $seeders = [
        'news'   => NewsAiSeeder::class,
        'serial' => SerialAiSeeder::class,
    ];

    public function handle(): int
    {
        $modelType = strtolower((string) $this->argument('model'));
        $count = (int) $this->option('count');

        if (! isset($this->seeders[$modelType])) {
            $this->error("不支援的 Model 類型: {$modelType}");
            $this->info('支援的類型: ' . implode(', ', array_keys($this->seeders)));

            return self::FAILURE;
        }

        $this->info("開始使用 AI 生成 {$count} 筆 {$modelType} 資料...");
        $this->newLine();

        $seederClass = $this->seeders[$modelType];
        $aiService = app(AiContentService::class);

        /** @var AiSeederInterface $seeder */
        $seeder = new $seederClass($aiService);

        $seeder->setCommand($this);

        $options = $this->buildOptions();

        try {
            $models = $seeder->generateMany($count, $options);
        } catch (\Throwable $e) {
            $this->error("生成失敗: {$e->getMessage()}");

            return self::FAILURE;
        }

        if (count($models) === 0) {
            $this->error('生成失敗: 沒有成功生成任何資料');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("完成！成功生成 " . count($models) . " 筆資料。");

        return self::SUCCESS;
    }

    /**
     * @return array{
     *     company: string|null,
     *     category: string|null,
     *     default_image: bool,
     *     type: string|null,
     *     author: string|null,
     *     chapters: int,
     *     units: int,
     *     youtube: string|null,
     *     post_image: bool
     * }
     */
    private function buildOptions(): array
    {
        return [
            'company'       => $this->option('company'),
            'category'      => $this->option('category'),
            'default_image' => (bool) $this->option('default-image'),
            'type'          => $this->option('type'),
            'author'        => $this->option('author'),
            'chapters'      => (int) ($this->option('chapters') ?: 3),
            'units'         => (int) ($this->option('units') ?: 5),
            'youtube'       => $this->option('youtube'),
            'post_image'    => (bool) $this->option('post-image'),
        ];
    }
}
