<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected $casts = ['created_at' => 'datetime'];

    /** Pages of an order open only with their signed link, so staff go to the order in the panel instead. */
    public static function link(string $path): string
    {
        return url(preg_replace('~^/?order/([^/]+)/.*$~', '/admin/orders/$1', $path));
    }
}
