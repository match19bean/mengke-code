<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\ImpersonationSkipsMultiFactor;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\View\WidgetsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use ReflectionClass;

class AdminPanelProvider extends PanelProvider
{
    /**
     * @var array<int, string>
     */
    public array $overlookExcludes = [];

    public function boot(): void
    {
        Filament::serving(function () {
            $user = auth()->user();
            if ($user) {
                //GA 顯示控制
                if (!empty($user->company->ga_property_id)) {
                    config(['analytics.property_id' => $user->company->ga_property_id]);
                }
            }
        });

        FilamentColor::register([
            //套件 eightynine-excel-import 會使用到
            'secondary' => Color::Amber,
        ]);

        FilamentView::registerRenderHook('panels::head.start', function () {
            return view('filament.partials.icons');
        });

    }

    public function panel(Panel $panel): Panel
    {
        if (config('project.show_filament_render_hooks')) {
            // Panel Hooks
            $panelHooks = new ReflectionClass(PanelsRenderHook::class);
            // Table Hooks
            $tableHooks = new ReflectionClass(TablesRenderHook::class);
            // Widget Hooks
            $widgetHooks = new ReflectionClass(WidgetsRenderHook::class);

            $panelHooks = $panelHooks->getConstants();
            $tableHooks = $tableHooks->getConstants();
            $widgetHooks = $widgetHooks->getConstants();

            foreach ($panelHooks as $hook) {
                $panel->renderHook($hook, function () use ($hook) {
                    return Blade::render('<div style="border: solid red 1px; padding: 2px;">{{ $name }}</div>', [
                        'name' => Str::of($hook)->remove('tables::'),
                    ]);
                });
            }
            foreach ($tableHooks as $hook) {
                $panel->renderHook($hook, function () use ($hook) {
                    return Blade::render('<div style="border: solid red 1px; padding: 2px;">{{ $name }}</div>', [
                        'name' => Str::of($hook)->remove('tables::'),
                    ]);
                });
            }
            foreach ($widgetHooks as $hook) {
                $panel->renderHook($hook, function () use ($hook) {
                    return Blade::render('<div style="border: solid red 1px; padding: 2px;">{{ $name }}</div>', [
                        'name' => Str::of($hook)->remove('tables::'),
                    ]);
                });
            }
        }

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->globalSearch(false)
            ->navigationGroups([
                NavigationGroup::make()->label('論壇管理')->collapsed(),
                NavigationGroup::make()->label('課程管理')->collapsed(),
                NavigationGroup::make()->label('連載專欄管理')->collapsed(),
                NavigationGroup::make()->label('商品管理')->collapsed(),
                NavigationGroup::make()->label('廣告與行銷')->collapsed(),
                NavigationGroup::make()->label('訂單管理')->collapsed(),
                NavigationGroup::make()->label('消息管理')->collapsed(),
                NavigationGroup::make()->label('全站管理')->collapsed(),
                NavigationGroup::make()->label('帳號管理')->collapsed(),
                NavigationGroup::make()->label('報表與儀表版')->collapsed(),
                NavigationGroup::make()->label('推薦管理')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('檢視Email')
                    ->url(config('app.env') !== 'local' ? config('app.url') : 'http://unlocking.test'
                        . ':' . config('project.mailpit_dashboard_port'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-envelope')
                    ->visible(fn (): bool => in_array((string) config('app.env'), ['local', 'staging'], true)),
            ])
            ->login(Login::class)
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->multiFactorAuthentication(
                providers: fn (): array => [
                    AppAuthentication::make()
                        ->recoverable()
                        ->brandName(config('app.name')),
                ],
                isRequired: fn (): bool => config('project.mfa_required'),
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(ImpersonationSkipsMultiFactor::class)
            ->colors([
                'danger'   => Color::Red,
                'gray'     => Color::Zinc,
                'info'     => Color::Blue,
                'primary'  => Color::Amber,
                'success'  => Color::Green,
                'warning'  => Color::Amber,
                'draft'    => Color::Cyan,
                'verified' => Color::Emerald,
                'pending'  => Color::Purple,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                AccountWidget::class,
//                PageViewsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
//                CspMiddleware::class
            ])
            ->authMiddleware([
                Authenticate::class,
                ImpersonationSkipsMultiFactor::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->maxContentWidth(Width::Full)
            ->spa();
    }
}
