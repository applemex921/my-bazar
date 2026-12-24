<?php

use App\Support\Storefront;
use Illuminate\Support\HtmlString;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        $value = Storefront::settings()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }
}

if (! function_exists('taka')) {
    /** ৳1,900 or, with decimals, ৳1,900.00 */
    function taka(float|int|null $amount, int $decimals = 0): string
    {
        $amount = (float) $amount;
        if ($decimals === 0 && floor($amount) !== $amount) {
            $decimals = 2;
        }

        return '৳'.number_format($amount, $decimals);
    }
}

if (! function_exists('icon')) {
    /** An inline SVG from resources/icons. */
    function icon(string $name, int $size = 20, string $class = ''): HtmlString
    {
        static $loaded = [];
        $loaded[$name] ??= is_file($path = resource_path("icons/{$name}.svg")) ? trim(file_get_contents($path)) : '';

        return new HtmlString('<svg class="icon '.e($class).'" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$loaded[$name].'</svg>');
    }
}

if (! function_exists('image_url')) {
    function image_url(?string $path): string
    {
        return asset($path ?: 'images/placeholder.svg');
    }
}

if (! function_exists('safe_link')) {
    /** Links typed in the admin panel: only web, mail, phone and local addresses. */
    function safe_link(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '#') {
            return '#';
        }
        if (preg_match('~^(https?://|mailto:|tel:)~i', $url)) {
            return $url;
        }

        return preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) ? '#' : url($url);
    }
}

if (! function_exists('bd_phone')) {
    /** 01XXXXXXXXX, or null when it is not a Bangladeshi mobile number. */
    function bd_phone(?string $phone): ?string
    {
        $bangla = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $digits = preg_replace('/\D/', '', str_replace($bangla, range(0, 9), (string) $phone));
        $digits = preg_replace('/^(00)?88(?=01)/', '', $digits);

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }
}
