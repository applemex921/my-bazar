<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * The public address of the live shop. It comes from APP_URL or, when that was never filled in,
 * from the address where the main admin opened the panel. A stranger can forge the address of a
 * request, so links in emails are never made from it.
 */
class SiteAddress
{
    public static function live(): ?string
    {
        foreach ([config('app.url'), setting('site_url')] as $address) {
            if (self::isPublic((string) parse_url((string) $address, PHP_URL_HOST))) {
                return rtrim((string) $address, '/');
            }
        }

        return null;
    }

    /** The domain without "www.", for sender addresses. */
    public static function domain(): ?string
    {
        $address = self::live();

        return $address ? preg_replace('/^www\./', '', strtolower((string) parse_url($address, PHP_URL_HOST))) : null;
    }

    /** Called when the main admin opens the panel, so a live shop works without touching any file. */
    public static function remember(Request $request): void
    {
        if (self::isPublic($request->getHost()) && setting('site_url') !== $request->root()) {
            Setting::put(['site_url' => $request->root()]);
        }
    }

    public static function isPublic(string $host): bool
    {
        return str_contains($host, '.')
            && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! preg_match('/\.(local|localhost|test|internal|lan|invalid|example)$/i', $host);
    }
}
