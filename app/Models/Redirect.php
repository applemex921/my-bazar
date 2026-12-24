<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sends an old link of the shop to a new page. */
class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'code' => 'integer'];

    protected static function booted(): void
    {
        // A link that is redirected now is no longer a missing page.
        static::saved(fn (Redirect $row) => MissingPage::where('path', $row->from_path)->delete());
    }
}
