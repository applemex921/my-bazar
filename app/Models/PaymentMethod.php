<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A number or account the customer sends money to by hand, like Nagad, Rocket or a bank. */
class PaymentMethod extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
