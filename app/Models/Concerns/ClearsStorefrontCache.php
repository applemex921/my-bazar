<?php

namespace App\Models\Concerns;

use App\Support\Storefront;

trait ClearsStorefrontCache
{
    protected static function bootClearsStorefrontCache(): void
    {
        static::saved(fn () => Storefront::flush());
        static::deleted(fn () => Storefront::flush());
    }
}
