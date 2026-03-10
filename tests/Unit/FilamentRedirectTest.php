<?php

use App\Traits\FilamentRedirect;

it('保留同 index query 並覆蓋 search 且移除 page', function (): void {
    $page = new FilamentRedirectTestPage(
        previousUrl: 'https://unlocking.test/admin/fake-resources?tab=category&filters[active][value]=1&sort=-created_at&page=3&search=old',
        record: new FilamentRedirectTestRecord(321),
    );

    $redirectUrl = $page->redirectUrl();
    $query = parse_url($redirectUrl, PHP_URL_QUERY);
    parse_str(is_string($query) ? $query : '', $parameters);

    expect($redirectUrl)->toStartWith('https://unlocking.test/admin/fake-resources?')
        ->and($parameters)->toMatchArray([
            'tab'     => 'category',
            'filters' => [
                'active' => [
                    'value' => '1',
                ],
            ],
            'sort'   => '-created_at',
            'search' => '321',
        ])
        ->and($parameters)->not->toHaveKey('page');
});

it('前一頁非同 index path 時僅回傳 search', function (): void {
    $page = new FilamentRedirectTestPage(
        previousUrl: 'https://unlocking.test/admin/other-resources?tab=category&filters[active][value]=1&page=2',
        record: new FilamentRedirectTestRecord(99),
    );

    $redirectUrl = $page->redirectUrl();
    $query = parse_url($redirectUrl, PHP_URL_QUERY);
    parse_str(is_string($query) ? $query : '', $parameters);

    expect($redirectUrl)->toStartWith('https://unlocking.test/admin/fake-resources?')
        ->and($parameters)->toBe([
            'search' => '99',
        ]);
});

class FilamentRedirectTestPage
{
    use FilamentRedirect;

    public ?string $previousUrl;

    public function __construct(?string $previousUrl, private readonly ?FilamentRedirectTestRecord $record)
    {
        $this->previousUrl = $previousUrl;
    }

    public function redirectUrl(): string
    {
        return $this->getRedirectUrl();
    }

    protected function getRecord(): ?FilamentRedirectTestRecord
    {
        return $this->record;
    }

    protected function getResource(): string
    {
        return FilamentRedirectTestResource::class;
    }
}

class FilamentRedirectTestRecord
{
    public function __construct(private readonly int $id)
    {
    }

    public function getKey(): int
    {
        return $this->id;
    }
}

class FilamentRedirectTestResource
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function getUrl(string $name = 'index', array $parameters = []): string
    {
        $baseUrl = 'https://unlocking.test/admin/fake-resources';

        if ($name !== 'index') {
            return $baseUrl;
        }

        if ($parameters === []) {
            return $baseUrl;
        }

        return $baseUrl . '?' . http_build_query($parameters);
    }
}
