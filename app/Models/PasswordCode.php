<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The 6-digit code from a "forgotten password" email or SMS. One per person, a new one replaces the old. */
class PasswordCode extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime'];
}
