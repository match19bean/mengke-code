<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

class MerchantCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->header('Origin', '');

        if ($request->isMethod('OPTIONS')) {
            return $this->buildCorsResponse($origin, new HttpResponse('', 204));
        }

        $response = $next($request);

        return $this->buildCorsResponse($origin, $response);
    }

    private function buildCorsResponse(string $origin, Response $response): Response
    {
        if (! empty($origin)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
            $response->headers->set('Access-Control-Max-Age', '3600');
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }
}
