<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Where a person goes after logging in. The page they asked for first is used only when it is a
 * normal page this person may open. A file, a background call or an old link would end on an error.
 */
class AfterLogin
{
    private const NOT_PAGES = ['admin.pulse', 'admin.orders.export', 'admin.orders.invoice', 'order.invoice', 'suggest', 'just-for-you', 'cart', 'sitemap', 'app.config', 'login', 'register', 'otp', 'logout', 'location', 'admin.login', 'google', 'google.callback', 'password.request', 'password.reset'];

    public static function url(User $user): string
    {
        $home = route($user->isStaff() ? 'admin.dashboard' : 'account');
        $wanted = session()->pull('url.intended');

        return is_string($wanted) && self::opens($wanted, $user) ? $wanted : $home;
    }

    private static function opens(string $url, User $user): bool
    {
        if (! str_starts_with($url, url('/'))) {
            return false;
        }
        $path = '/'.ltrim(substr($url, strlen(url('/'))), '/');
        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (HttpExceptionInterface) {
            return false;
        }
        $name = (string) $route->getName();
        if ($route->isFallback || $name === '' || in_array($name, self::NOT_PAGES, true)) {
            return false;
        }

        return str_starts_with($name, 'admin.') === $user->isStaff();
    }
}
