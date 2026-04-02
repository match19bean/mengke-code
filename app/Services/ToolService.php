<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\IpUtils;

class ToolService
{
    public static function sanitization(string $fileName): string
    {
        return preg_replace('/[\/:*?<>|]++/', '', $fileName) ?? '';
    }

    public static function getRealIpAddr(?Request $request = null): string
    {
        $request ??= request();

        return $request->header('cf-connecting-ip') ?? ($request->ip() ?? '');
    }

    public static function isIpInWhiteList(?Request $request = null): bool
    {
        $requestIp = self::getRealIpAddr($request);

        $isPrivate = IpUtils::checkIp($requestIp, [
            '10.0.0.0/8',      // 10.0.0.0 - 10.255.255.255
            '172.16.0.0/12',   // 172.16.0.0 - 172.31.255.255
            '192.168.0.0/16',  // 192.168.0.0 - 192.168.255.255
        ]);
        if ($isPrivate) {
            return true;
        }

        $companyIps = collect(Arr::wrap(config('project.company_ip')))
            ->filter(fn ($value) => filled($value))
            ->flatMap(fn ($value) => array_map('trim', explode(',', (string) $value)))
            ->filter(fn ($value) => filled($value))
            ->values()
            ->all();
        return in_array($requestIp, $companyIps, true);
    }

    /**
     * 判斷當前請求是否來自中國（CN）。
     */
    public static function isFromChina(?Request $request = null): bool
    {
        $request ??= request();

        $countryCode = collect([
            $request->header('cf-ipcountry'),
            $request->header('cloudfront-viewer-country'), // 只有用 CloudFront 才會有
            $request->header('x-country-code'), // 你自訂才會有
        ])->first(fn ($value) => is_string($value) && $value !== '');

        if ($countryCode !== null) {
            return strtoupper($countryCode) === 'CN';
        }

        $ip = self::getRealIpAddr($request);

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        if (function_exists('geoip_country_code_by_name')) {
            $geoipCountryCode = (string) @geoip_country_code_by_name($ip);
            if ($geoipCountryCode === '') {
                return false;
            }

            return strtoupper($geoipCountryCode) === 'CN';
        }

        return false;
    }
}
