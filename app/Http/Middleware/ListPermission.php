<?php

namespace App\Http\Middleware;

use App\Support\AdminResources;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Categories, banners, coupons and the other simple lists each need their own permission. */
class ListPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        Gate::authorize(AdminResources::get((string) $request->route('resource'))['permission']);

        return $next($request);
    }
}
