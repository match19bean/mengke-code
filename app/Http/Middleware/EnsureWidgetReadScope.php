<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWidgetReadScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $tokenType = (string) $request->attributes->get('widget_token_type', '');
        $scopes = $request->attributes->get('widget_token_scopes', []);
        $scopeList = is_array($scopes) ? $scopes : [];

        if ($tokenType !== 'widget_read' || ! in_array('widget:read', $scopeList, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'key_scope_forbidden',
                'message' => 'Token does not have widget:read scope.',
            ], 403);
        }

        return $next($request);
    }
}
