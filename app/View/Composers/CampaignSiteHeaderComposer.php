<?php

namespace App\View\Composers;

use App\Enums\AdAreaEnum;
use App\Models\Ad;
use App\Services\Carts\CartService;
use App\Settings\MenuSettings;
use Illuminate\View\View;

class CampaignSiteHeaderComposer
{
    public function compose(View $view): void
    {
        $menuItems = $this->resolveMenuItems();
        $currentPath = (string) request()->path();
        $currentQuery = (string) request()->getQueryString();
        $currentUri = $currentQuery !== '' ? '/' . trim($currentPath, '/') . '?' . $currentQuery : '/' . trim($currentPath, '/');
        $isAuthenticated = auth()->check();

        $view->with('campaignHeaderLogoUrl', $this->resolveLogoUrl());
        $view->with('campaignHeaderMenuItems', $menuItems);
        $view->with('campaignHeaderSearchBaseUrl', '/shop/search');
        $view->with('campaignHeaderMemberUrl', $isAuthenticated ? '/member' : '/login?redirect=' . urlencode($currentUri));
        $view->with('campaignHeaderCartUrl', '/cart');
        $view->with('campaignHeaderCartCount', $this->resolveCartCount());
    }

    /**
     * @return array<int, array{title: string, slug: string, href: string, active: bool}>
     */
    private function resolveMenuItems(): array
    {
        $menuSettings = new MenuSettings();
        $mainMenu = is_array($menuSettings->main_menu ?? null) ? $menuSettings->main_menu : [];

        return collect($mainMenu)
            ->filter(function (mixed $item): bool {
                return is_string($item['title'] ?? null)
                    && is_string($item['slug'] ?? null)
                    && (bool) ($item['active'] ?? false) === true;
            })
            ->map(function (array $item): array {
                $slug = trim((string) $item['slug']);
                $href = $slug === 'shop' ? '/shop/leaderboard' : '/' . ltrim($slug, '/');

                return [
                    'title'  => (string) $item['title'],
                    'slug'   => $slug,
                    'href'   => $href,
                    'active' => $slug === 'shop',
                ];
            })
            ->values()
            ->all();
    }

    private function resolveLogoUrl(): string
    {
        $logoAd = Ad::query()
            ->where('area', AdAreaEnum::LOGO)
            ->where('company_id', 4)
            ->valid()
            ->orderBy('sort')
            ->first();

        if ($logoAd instanceof Ad) {
            $logoAd->append(['imgUrl']);
            $logoUrl = (string) $logoAd->imgUrl;

            if ($logoUrl !== '') {
                return $logoUrl;
            }
        }

        return secure_asset('platform/favicon/favicon.svg');
    }

    private function resolveCartCount(): int
    {
        try {
            return (new CartService())->getCartCount();
        } catch (\Throwable) {
            return 0;
        }
    }
}
