<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTeknisi
{
    /**
     * Panel teknisi: admin dan teknisi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canAccessTeknisi(), 403);

        return $next($request);
    }
}
