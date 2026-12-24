<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['from_admin' => 'boolean'];

    /** Who in the shop wrote it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
