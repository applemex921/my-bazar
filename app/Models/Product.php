<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const FLAGS = ['PRE ORDER', 'New Arrival', 'Best Selling', 'Offered Items', 'Free Delivery'];

    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'float',
        'compare_price' => 'float',
        'is_combo' => 'boolean',
        'free_delivery' => 'boolean',
        'is_top_selling' => 'boolean',
        'is_suggested' => 'boolean',
        'is_active' => 'boolean',
        'is_noindex' => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    public function comboItems(): HasMany
    {
        return $this->hasMany(ComboItem::class, 'combo_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('products.is_active', true);
    }

    public function url(): string
    {
        return route('product', $this->slug);
    }

    public function hasDiscount(): bool
    {
        return $this->compare_price !== null && $this->compare_price > $this->price;
    }

    public function savedAmount(): float
    {
        return $this->hasDiscount() ? $this->compare_price - $this->price : 0;
    }

    public function savingPercent(int $decimals = 0): string
    {
        return $this->hasDiscount() ? (string) round($this->savedAmount() / $this->compare_price * 100, $decimals) : '0';
    }

    /**
     * How many can be sold now. A combo is limited by its scarcest part.
     */
    public function available(): int
    {
        if (! $this->is_combo) {
            return max(0, $this->stock);
        }
        if ($this->comboItems->isEmpty()) {
            return max(0, $this->stock);
        }

        return (int) max(0, $this->comboItems->min(fn (ComboItem $item) => intdiv(max(0, $item->product?->stock ?? 0), max(1, $item->quantity))));
    }

    /**
     * Combo parts with the combo price shared out by each part's normal price.
     *
     * @return array<int, array{name: string, image: ?string, quantity: int, price: float}>
     */
    public function comboBreakdown(int $quantity = 1): array
    {
        $items = $this->comboItems->filter(fn (ComboItem $item) => $item->product !== null)->values();
        $normal = $items->sum(fn (ComboItem $item) => $item->product->price * $item->quantity);
        $left = round($this->price * $quantity, 2);
        $rows = [];

        foreach ($items as $index => $item) {
            $share = $index === $items->count() - 1 || $normal <= 0
                ? $left
                : round($this->price * $quantity * $item->product->price * $item->quantity / $normal, 2);
            $left = round($left - $share, 2);
            $rows[] = [
                'product_id' => $item->product_id,
                'name' => $item->product->name,
                'image' => $item->product->image,
                'quantity' => $item->quantity * $quantity,
                'price' => $share,
            ];
        }

        return $rows;
    }
}
