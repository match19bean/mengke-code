<?php

namespace App\Providers;

use App\Enums\RolesEnum;
use App\Models\User;
use App\Services\CampaignKit\AppCampaignCtaAdapter;
use App\Services\CampaignKit\AppCampaignRepository;
use App\Contracts\Coupons\CouponCheckoutServiceInterface;
use App\Services\Coupons\CouponCheckoutService;
use App\Services\Events\Support\EloquentCouponRepository;
use App\Services\Orders\OrderCouponLifecycleService;
use App\Support\Coupons\CouponReasonMessageResolver;
use App\TiptapBlocks\CarouselBlock;
use App\View\Composers\CampaignSiteHeaderComposer;
use App\View\Composers\WebsiteComposer;
use Dedoc\Scramble\Scramble;
use Discount\Kernel\Contracts\CartPromotionEngineInterface;
use Discount\Kernel\Contracts\CouponApplicationServiceInterface;
use Discount\Kernel\Contracts\CouponCodeGeneratorInterface;
use Discount\Kernel\Contracts\CouponDiscountEngineInterface;
use Discount\Kernel\Contracts\CouponEligibilityInterface;
use Discount\Kernel\Contracts\CouponRepositoryInterface;
use Discount\Kernel\Contracts\DiscountEngineInterface;
use Discount\Kernel\Engines\DefaultCartPromotionEngine;
use Discount\Kernel\Engines\DefaultCouponApplicationService;
use Discount\Kernel\Engines\DefaultCouponCodeGenerator;
use Discount\Kernel\Engines\DefaultCouponDiscountEngine;
use Discount\Kernel\Engines\DefaultCouponEligibilityEngine;
use Discount\Kernel\Engines\DefaultDiscountEngine;
use EightyNine\ExcelImportAction\ExcelImportAction;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Lalalili\CampaignKit\Contracts\CampaignCtaAdapterContract;
use Lalalili\CampaignKit\Contracts\CampaignLayoutResolverContract;
use Lalalili\CampaignKit\Contracts\CampaignRepositoryContract;
use Lalalili\CampaignKit\Support\ConfigCampaignLayoutResolver;
use URL;

class AppServiceProvider extends ServiceProvider
{
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('widget-token', function (Request $request) {
            return Limit::perMinute((int) config('widget.rate_limits.token_exchange'))
                ->by($request->ip());
        });

        RateLimiter::for('widget-server-token', function (Request $request) {
            return Limit::perMinute((int) config('widget.rate_limits.server_token_exchange'))
                ->by('widget-server-token:' . $request->ip());
        });

        RateLimiter::for('widget-similar', function (Request $request) {
            $merchantId = $request->attributes->get('widget_merchant_id', $request->ip());

            return Limit::perMinute((int) config('widget.rate_limits.similar'))
                ->by('widget-similar:' . $merchantId);
        });

        RateLimiter::for('widget-search', function (Request $request) {
            $merchantId = $request->attributes->get('widget_merchant_id', $request->ip());

            return Limit::perMinute((int) config('widget.rate_limits.search'))
                ->by('widget-search:' . $merchantId);
        });

        RateLimiter::for('widget-product-upsert', function (Request $request) {
            $merchantId = $request->attributes->get('widget_merchant_id', $request->ip());

            return Limit::perMinute((int) config('widget.rate_limits.product_upsert'))
                ->by('widget-product-upsert:' . $merchantId);
        });

        RateLimiter::for('widget-product-batch-upsert', function (Request $request) {
            $merchantId = $request->attributes->get('widget_merchant_id', $request->ip());

            return Limit::perMinute((int) config('widget.rate_limits.product_batch_upsert'))
                ->by('widget-product-batch-upsert:' . $merchantId);
        });

        RateLimiter::for('widget-product-status', function (Request $request) {
            $merchantId = $request->attributes->get('widget_merchant_id', $request->ip());

            return Limit::perMinute((int) config('widget.rate_limits.product_status'))
                ->by('widget-product-status:' . $merchantId);
        });
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CouponRepositoryInterface::class, EloquentCouponRepository::class);
        $this->app->singleton(DiscountEngineInterface::class, DefaultDiscountEngine::class);
        $this->app->singleton(CartPromotionEngineInterface::class, DefaultCartPromotionEngine::class);
        $this->app->singleton(CouponEligibilityInterface::class, DefaultCouponEligibilityEngine::class);
        $this->app->singleton(CouponCodeGeneratorInterface::class, DefaultCouponCodeGenerator::class);
        $this->app->singleton(CouponDiscountEngineInterface::class, DefaultCouponDiscountEngine::class);
        $this->app->singleton(CouponApplicationServiceInterface::class, DefaultCouponApplicationService::class);
        $this->app->singleton(CouponCheckoutServiceInterface::class, CouponCheckoutService::class);
        $this->app->singleton(OrderCouponLifecycleService::class, OrderCouponLifecycleService::class);
        $this->app->singleton(CouponReasonMessageResolver::class, CouponReasonMessageResolver::class);
        $this->app->singleton(CampaignRepositoryContract::class, AppCampaignRepository::class);
        $this->app->singleton(CampaignCtaAdapterContract::class, AppCampaignCtaAdapter::class);
        $this->app->singleton(CampaignLayoutResolverContract::class, ConfigCampaignLayoutResolver::class);

        if (
            ! class_exists(ExcelImportAction::class)
            && class_exists(\EightyNine\ExcelImport\ExcelImportAction::class)
        ) {
            class_alias(
                \EightyNine\ExcelImport\ExcelImportAction::class,
                ExcelImportAction::class
            );
        }

        if ($this->app->environment('local')) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }

        //        TiptapEditor::configureUsing(function (TiptapEditor $component) {
        //            $component
        //                ->collapseBlocksPanel()
        //                ->blocks([
        //                    CarouselBlock::class,
        //                ]);
        //        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::unguard();

        Model::shouldBeStrict(!$this->app->isProduction());

        $this->configureRateLimiting();

        //https://spatie.be/docs/laravel-permission/v6/basic-usage/super-admin
        Gate::before(function ($user, $ability) {
            return $user->hasRole(RolesEnum::SUPER_ADMIN->value) ? true : null;
        });

        $this->configureSecureUrls();

        View::composer(
            [
                'components.aitehub.index',
                'components.jenny-lei.index',
                'components.yunwu.index',
            ],
            WebsiteComposer::class
        );

        View::composer(
            [
                'campaigns.type1',
                'campaigns.type1_mobile',
            ],
            CampaignSiteHeaderComposer::class
        );

        Vite::prefetch(concurrency: 3);

        if ($this->app->runningUnitTests()) {
            Vite::useHotFile(storage_path('framework/testing.vite.hot'));
        }
        //https://gist.github.com/simonhamp/549e8821946e2c40a617c85d2cf5af5e
        /**
         * Paginate a standard Laravel Collection.
         *
         * @param int $perPage
         * @param int $total
         * @param int $page
         * @param string $pageName
         * @return array
         */
        Collection::macro('paginate', function ($perPage, $total = null, $page = null, $pageName = 'page'): LengthAwarePaginator {
            $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

            return new LengthAwarePaginator(
                $this->forPage($page, $perPage)->values(),
                $total ?: $this->count(),
                $perPage,
                $page,
                [
                    'path'     => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => $pageName,
                ]
            );
        });

        FileUpload::configureUsing(fn (FileUpload $fileUpload) => $fileUpload
            ->visibility('public'));

        ImageColumn::configureUsing(fn (ImageColumn $imageColumn) => $imageColumn
            ->visibility('public'));

        ImageEntry::configureUsing(fn (ImageEntry $imageEntry) => $imageEntry
            ->visibility('public'));

        Table::configureUsing(fn (Table $table) => $table
            ->deferFilters(false)
            ->filtersFormMaxHeight('75vh'));

        Fieldset::configureUsing(fn (Fieldset $fieldset) => $fieldset
            ->columnSpanFull());

        Grid::configureUsing(fn (Grid $grid) => $grid
            ->columnSpanFull());

        Section::configureUsing(fn (Section $section) => $section
            ->columnSpanFull());

        FilamentAsset::register([
            Js::make('rich-content-plugins/youtube', __DIR__ . '/../../resources/js/dist/filament/rich-content-plugins/youtube.js')->loadedOnRequest(),
        ]);

        Scramble::configure()
            ->routes(function (Route $route) {
                return Str::startsWith($route->uri, 'api/v1/products');
                //                return Str::startsWith($route->uri, 'api/v1/products') && Str::contains($route->uri, ['main']);
            });

        Gate::define('viewApiDocs', function (User $user) {
            return $user->is_super_admin;
            //            return in_array($user->email, ['']);
        });

        /*        Blade::directive('cspNonce', fn () => "<?php echo app('csp_nonce') ?? ''; ?>");*/

        FilamentAsset::register([
            Js::make('alpine-ui', 'https://unpkg.com/@alpinejs/ui@3.13.3-beta.1/dist/cdn.min.js'),
            Js::make('tus', secure_asset('js/tus.min.js')),
            Js::make('filepond', secure_asset('js/filepond.min.js')),
            Js::make('FilePondPluginMediaPreview', secure_asset('js/filepond-plugin-media-preview.min.js')),
            Js::make('FilePondPluginFileValidateType', secure_asset('js/filepond-plugin-file-validate-type.min.js')),
            Css::make('filepond-plugin-media-preview', secure_asset('css/filepond-plugin-media-preview.css')),
        ]);
    }

    protected function configureSecureUrls(): void
    {
        if ($this->app->runningUnitTests()) {
            URL::forceHttps(false);
            return;
        }

        if ($this->app->runningInConsole()) {
            return;
        }

        /** @var Request $request */
        $request = $this->app->make('request');

        $forwardedProto = strtolower((string) ($request->headers->get('x-forwarded-proto') ?? $request->server->get('HTTP_X_FORWARDED_PROTO')));
        $frontEndHttps = strtolower((string) ($request->headers->get('front-end-https') ?? $request->server->get('HTTP_FRONT_END_HTTPS')));
        $forwardedSsl = strtolower((string) ($request->headers->get('x-forwarded-ssl') ?? $request->server->get('HTTP_X_FORWARDED_SSL')));
        $forwardedPort = (string) ($request->headers->get('x-forwarded-port') ?? $request->server->get('HTTP_X_FORWARDED_PORT'));
        $appUrl = (string) config('app.url');

        $usesForwardedHttps = str_contains($forwardedProto, 'https')
            || $frontEndHttps === 'on'
            || $frontEndHttps === '1'
            || $forwardedSsl === 'on'
            || $forwardedPort === '443';

        // 排除 Android 模擬器的 API 請求（10.0.2.2 是模擬器訪問宿主機的 IP）
        $isAndroidEmulator = str_contains((string) $request->server->get('HTTP_HOST'), '10.0.2.2');
        $isApiRoute = str_starts_with($request->path(), 'api/');

        $shouldForceHttps = $request->isSecure()
            || $usesForwardedHttps
            || str_starts_with(strtolower($appUrl), 'https://')
            || $this->app->environment(['production', 'staging']);

        // 開發環境的 API 路由或 Android 模擬器不強制 HTTPS
        if ($this->app->environment('local') && ($isApiRoute || $isAndroidEmulator)) {
            $shouldForceHttps = false;
        }

        URL::forceHttps($shouldForceHttps);

        if ($shouldForceHttps) {
            $request->server->set('HTTPS', 'on');
        }

        if ($rootUrl = $request->getSchemeAndHttpHost()) {
            URL::useOrigin($rootUrl);
            URL::useAssetOrigin($rootUrl);
        }
    }
}
