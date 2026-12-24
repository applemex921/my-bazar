<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use Concerns\ClearsStorefrontCache;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_noindex' => 'boolean'];

    public function url(): string
    {
        return route('page', $this->slug);
    }
}
