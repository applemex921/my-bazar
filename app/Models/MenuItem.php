<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    use Concerns\ClearsStorefrontCache;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function href(): string
    {
        return $this->category ? $this->category->url() : safe_link($this->url);
    }
}
