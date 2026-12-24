<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A payment company the admin described in the panel: where to ask, what to send, and where the answer is. */
class CustomGateway extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'password' => 'encrypted'];

    protected $hidden = ['password'];
}
