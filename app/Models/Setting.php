<?php

namespace App\Models;

use App\Support\Storefront;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function put(array $values): void
    {
        $rows = [];
        foreach ($values as $key => $value) {
            $rows[] = ['key' => $key, 'value' => is_array($value) ? json_encode($value) : $value];
        }
        static::upsert($rows, ['key'], ['value']);
        Storefront::flush();
    }
}
