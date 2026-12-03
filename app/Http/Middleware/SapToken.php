<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Autentikasi API SAP: Bearer token per company code (config foodtrace.sap_tokens). */
class SapToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        $company = $token ? array_search($token, config('foodtrace.sap_tokens', []), true) : false;
        if ($company === false) {
            return response()->json(['message' => 'Token SAP tidak valid.'], 401);
        }
        $request->attributes->set('company_code', $company);

        return $next($request);
    }
}
