<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An address people opened that does not exist, so the admin can redirect it. */
class MissingPage extends Model
{
    protected $guarded = ['id'];
}
