<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockDevOnlyRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('_boost/*') && ! app()->environment('local', 'testing')) {
            abort(404);
        }

        return $next($request);
    }
}
