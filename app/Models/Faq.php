<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question and its answer on the FAQ page. */
class Faq extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
