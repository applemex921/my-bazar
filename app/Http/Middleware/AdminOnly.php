<?php

namespace App\Http\Middleware;

use App\Support\SiteAddress;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets the main admin, managers and sellers into the panel. What each may do is checked per route with "can:". */
class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $request->expectsJson() ? response()->json(['message' => 'Please log in again.'], 401) : redirect()->guest(route('admin.login'));
        }
        if (! $user->isStaff() || $user->is_blocked) {
            abort_unless($request->isMethod('GET') && ! $request->expectsJson(), 403);

            return redirect()->route($user->is_blocked ? 'home' : 'account')->with('error', 'That page is only for people who work in the shop.');
        }

        // On a live site, the password that came with the shop must be changed before anything else.
        if (app()->isProduction() && (string) setting('first_admin') === (string) $user->id && ! $request->routeIs('admin.me', 'admin.me.save')) {
            return redirect()->route('admin.me')->with('error', 'Please change the first password to continue.');
        }

        if ($user->role === 'admin') {
            SiteAddress::remember($request);
        }

        return $next($request);
    }
}
