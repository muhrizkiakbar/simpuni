<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperadminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || $request->user()->type_user !== 'superadmin') {
            abort(403, 'You must be a superadmin to access this resource.');
        }

        return $next($request);
    }
}
