<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** An article on the blog. */
class Post extends Model
{
    use Concerns\ClearsStorefrontCache;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_noindex' => 'boolean'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function url(): string
    {
        return route('post', $this->slug);
    }
}
