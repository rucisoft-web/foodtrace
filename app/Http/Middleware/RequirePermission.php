<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        if (! $user || ! $user->active || ! $user->allows($permission)) {
            abort(403, 'Peran Anda tidak memiliki akses ke menu ini.');
        }

        return $next($request);
    }
}
