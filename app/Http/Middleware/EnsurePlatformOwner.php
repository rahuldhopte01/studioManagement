<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePlatformOwner
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || !auth()->user()->isPlatformOwner()) {
            abort(403, 'Permission Denied.');
        }

        return $next($request);
    }
}
