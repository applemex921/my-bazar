<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeSection extends Model
{
    use Concerns\ClearsStorefrontCache;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'on_phone' => 'boolean', 'on_computer' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
