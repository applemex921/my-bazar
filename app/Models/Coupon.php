<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'float',
        'min_order' => 'float',
        'max_discount' => 'float',
        'expires_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
            ->where(fn (Builder $q) => $q->whereNull('usage_limit')->orWhereColumn('used', '<', 'usage_limit'));
    }

    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === 'fixed' ? $this->value : $subtotal * $this->value / 100;
        if ($this->type !== 'fixed' && $this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }
}
