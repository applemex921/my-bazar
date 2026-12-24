<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\ListPermission;
use App\Http\Middleware\TrackVisit;
use App\Services\OldLinks;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => AdminOnly::class, 'track' => TrackVisit::class, 'list' => ListPermission::class]);
        $middleware->validateCsrfTokens(except: ['payment/*']);
        // Ask who it is before looking anything up, so a guest is sent to log in and never sees a 404.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: AdminOnly::class);
        // A new password logs the person out everywhere else.
        $middleware->authenticateSessions();
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()?->isStaff() ? 'admin.dashboard' : 'account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A dead link, an address meant for a form or a form left open too long should not end on an error page.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }
            $status = $e->getStatusCode();
            $user = $request->hasSession() ? $request->user() : null;
            $inPanel = $request->is('admin', 'admin/*') && $user?->isStaff();

            if ($status === 404 && ! $inPanel && ($moved = app(OldLinks::class)->answer($request))) {
                return $moved;
            }
            if ($status === 419) {
                return back()->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))->with('error', 'This page was open for a long time. Please try again.');
            }
            if ($status === 405 && $request->isMethod('GET')) {
                return redirect()->route($inPanel ? 'admin.dashboard' : ($user ? 'account' : 'home'));
            }
            if ($inPanel && $request->isMethod('GET') && in_array($status, [403, 404], true) && ! $request->routeIs('admin.dashboard')) {
                return redirect()->route('admin.dashboard')->with('error', $status === 403 ? 'Your account is not allowed to open that page. The main admin can turn it on.' : 'That page is not here any more. It may have been deleted.');
            }

            return null;
        });
    })->create();
