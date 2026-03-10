<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureServerWriteScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $tokenType = (string) $request->attributes->get('widget_token_type', '');
        $scopes = $request->attributes->get('widget_token_scopes', []);
        $scopeList = is_array($scopes) ? $scopes : [];

        if ($tokenType !== 'server_write' || ! in_array('catalog:write', $scopeList, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'key_scope_forbidden',
                'message' => 'Token does not have catalog:write scope.',
            ], 403);
        }

        return $next($request);
    }
}
