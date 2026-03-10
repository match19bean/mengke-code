<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CspMiddleware
{
    public function handle(Request $request, Closure $next): HttpResponse
    {
        // 若後續要用 nonce，可保留
        //        $nonce = base64_encode(random_bytes(18));
        //        app()->instance('csp_nonce', $nonce);

        $response = $next($request);

        $script = [
            "'self'",
            "'unsafe-eval'",
            "'unsafe-inline'",
            'https://www.googletagmanager.com',
            'https://static.cloudflareinsights.com',
            'https://www.google-analytics.com',
            'https://unpkg.com',
        ];

        $style = [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://fonts.bunny.net',

            // TODO: Gordon已新增白名單，後續可依狀況調整
            'blob:',
        ];

        $img = [
            "'self'",
            'data:',
            'blob:',
            'https://unlocking.today',
            'https://www.googletagmanager.com',
            'https://d3gwkvew0jd6kn.cloudfront.net',
            'https://www.google.com.tw',
            'https://i.vimeocdn.com',
            'https://i.ytimg.com',
            'https://unlocking-dev.s3.ap-northeast-1.amazonaws.com',
            'https://static.xx.fbcdn.net',
            // TODO: Gordon已新增白名單，後續可依狀況調整
            'https://unlocking.test',
            'https://timelesspub-storage.s3-ap-northeast-1.amazonaws.com',
        ];

        $font = [
            "'self'",
            'data:',
            'blob:',
            'https://fonts.bunny.net',
            'https://fonts.gstatic.com',
            'https://unlocking.today',
        ];

        $connect = [
            "'self'",
            'https://unlocking.today',
            'https://analytics.google.com',
            'https://www.google-analytics.com',
            'https://vimeo.com',
            'https://d3gwkvew0jd6kn.cloudfront.net',
            'https://stats.g.doubleclick.net',
            'https://global.upload.vimeo.com',

            // TODO: Gordon已新增白名單，後續可依狀況調整
            'https://d16jrmkosebcos.cloudfront.net',
            'blob:',
        ];

        $media = [
            "'self'",
            'https://unlocking.today',
        ];

        $worker = [
            "'self'",
            'blob:',
        ];

        $form = [
            "'self'",
            'https://payment-stage.ecpay.com.tw',
            'https://payment.ecpay.com.tw',
        ];

        $frame = [
            "'self'",
            'https://player.vimeo.com',
            'https://www.google.com',
            'https://www.youtube.com'
        ];

        // --- local 環境加上 Vite dev server ---
        if (app()->environment('local')) {
            // 你要求的：加到 script-src
            $script[] = 'http://localhost:35173';
            $script[] = 'http://localhost:38000';

            $style[] = 'http://localhost:35173';
            $style[] = 'http://localhost:38000';

            $font[] = 'http://localhost:35173';
            $font[] = 'https://unlocking.test';

            $connect[] = 'ws://localhost:35173';
            $connect[] = 'http://localhost:35173';

            $img[] = 'https://unlocking.test';
            $img[] = 'http://localhost:38000';
        }

        $policy = implode('', [
            "default-src 'self';",
            'script-src '.implode(' ', $script).';',
            'style-src '.implode(' ', $style).';',
            'img-src '.implode(' ', $img).';',
            'font-src '.implode(' ', $font).';',
            'connect-src '.implode(' ', $connect).';',
            'media-src '.implode(' ', $media).';',
            'worker-src '.implode(' ', $worker).';',
            'form-action '.implode(' ', $form).';',
            'frame-src '.implode(' ', $frame).';',
            "frame-ancestors 'self';",
            "base-uri 'self';",
            "object-src 'none';",
            // 如需啟用，請放在正式 CSP（Report-Only 會被忽略）
            app()->environment('local') ? '' : 'upgrade-insecure-requests;',
        ]);

        // 先觀察
        //        $response->headers->set('Content-Security-Policy-Report-Only', $policy);

        // 若確認無誤再改成正式
        $response->headers->set('Content-Security-Policy', $policy);

        return $response;
    }
}
