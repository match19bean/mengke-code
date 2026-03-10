<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Lab404\Impersonate\Services\ImpersonateManager;
use Symfony\Component\HttpFoundation\Response;

class ImpersonationSkipsMultiFactor
{
    /**
     * 處理後台請求：若前台標記 MFA 未通過則強制登出並導向 MFA 挑戰或設定頁。
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        $loginUrl = Filament::getLoginUrl() ?? '/';

        if (app(ImpersonateManager::class)->isImpersonating()) {
            return $next($request);
        }

        $user = Filament::auth()->user();

        if (! $user instanceof Authenticatable) {
            return redirect()->guest($loginUrl);
        }

        if ($this->isMultiFactorRoute($request)) {
            return $next($request);
        }

        if (session()->get('filament_admin_mfa_passed') === false) {
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();

            if ($this->hasEnabledMultiFactorProvider($user)) {
                return redirect()->guest($this->getMultiFactorChallengeUrl());
            }

            return redirect()->guest($this->getMultiFactorSetUpRequiredUrl());
        }

        if (config('project.mfa_required') && (! $this->hasEnabledMultiFactorProvider($user))) {
            return redirect()->guest($this->getMultiFactorSetUpRequiredUrl());
        }

        if ($this->hasEnabledMultiFactorProvider($user)) {
            return $next($request);
        }

        return $next($request);
    }

    /**
     * 取得 MFA 挑戰頁的登入 URL，附帶 mfa=1 參數以提示需要驗證。
     */
    protected function getMultiFactorChallengeUrl(): string
    {
        $loginUrl = Filament::getLoginUrl() ?? '/';

        return $loginUrl . (str_contains($loginUrl, '?') ? '&' : '?') . 'mfa=1';
    }

    /**
     * 取得 MFA 設定必填頁面 URL，若路由未註冊則手動組合路徑以避免例外。
     */
    protected function getMultiFactorSetUpRequiredUrl(): string
    {
        if (Route::has('filament.admin.auth.multi-factor-authentication.set-up-required')) {
            return Filament::getSetUpRequiredMultiFactorAuthenticationUrl()
                ?? '/multi-factor-authentication/set-up-required';
        }

        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return '/admin/multi-factor-authentication/set-up-required';
        }

        $prefix = $panel->getMultiFactorAuthenticationRoutePrefix();
        $baseUrl = Filament::getUrl() ?? '/';

        return rtrim($baseUrl, '/') . '/' . ltrim($prefix, '/') . '/set-up-required';
    }

    /**
     * 判斷是否有可用的 MFA Provider 且對該使用者啟用。
     */
    protected function hasEnabledMultiFactorProvider(Authenticatable $user): bool
    {
        try {
            foreach (Filament::getMultiFactorAuthenticationProviders() as $provider) {
                if ($provider->isEnabled($user)) {
                    return true;
                }
            }

            return false;
        } catch (MissingAttributeException $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * 判斷目前請求是否位於多因子驗證相關路由，避免導向造成迴圈。
     */
    protected function isMultiFactorRoute(Request $request): bool
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return $request->routeIs('filament.admin.auth.multi-factor-authentication.*');
        }

        $prefix = $panel->getMultiFactorAuthenticationRoutePrefix();
        $path = '/' . trim($request->path(), '/');
        $panelPath = '/' . trim($panel->getPath(), '/');
        $multiFactorPath = $panelPath . '/' . trim($prefix, '/');

        return $request->routeIs('filament.admin.auth.multi-factor-authentication.*')
            || str_starts_with($path, $multiFactorPath);
    }
}
