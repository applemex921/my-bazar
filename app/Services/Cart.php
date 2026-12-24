<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The shopping cart, kept in the session as product id => quantity.
 */
class Cart
{
    public const MAX_QUANTITY = 99;

    private ?Collection $lines = null;

    /** @return Collection<int, object{product: Product, quantity: int, total: float}> */
    public function lines(): Collection
    {
        if ($this->lines !== null) {
            return $this->lines;
        }
        $quantities = $this->quantities();
        $products = Product::active()->with('comboItems.product')->whereIn('id', array_keys($quantities))->get()->keyBy('id');

        return $this->lines = collect($quantities)
            ->filter(fn ($quantity, $id) => $products->has($id))
            ->map(fn ($quantity, $id) => (object) [
                'product' => $products[$id],
                'quantity' => $quantity,
                'total' => round($products[$id]->price * $quantity, 2),
            ])->values();
    }

    public function quantities(): array
    {
        return session('cart', []);
    }

    public function quantity(int $productId): int
    {
        return $this->quantities()[$productId] ?? 0;
    }

    /** Sets a quantity, held to what is in stock. Returns what was stored. */
    public function set(Product $product, int $quantity): int
    {
        $quantity = max(0, min($quantity, self::MAX_QUANTITY, $product->available()));
        $cart = $this->quantities();
        if ($quantity === 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = $quantity;
        }
        $this->store($cart);

        return $quantity;
    }

    public function remove(int $productId): void
    {
        $cart = $this->quantities();
        unset($cart[$productId]);
        $this->store($cart);
    }

    public function clear(): void
    {
        $this->store([]);
        session()->forget('coupon');
    }

    public function count(): int
    {
        return $this->lines()->count();
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('total'), 2);
    }

    public function shipping(?string $district): float
    {
        if (! $district || $this->lines()->isEmpty()) {
            return 0;
        }
        $freeOver = (float) setting('free_shipping_over', 0);
        if (($freeOver > 0 && $this->subtotal() >= $freeOver) || $this->lines()->every(fn ($line) => $line->product->free_delivery)) {
            return 0;
        }

        return (float) ($district === setting('home_district', 'Dhaka') ? setting('shipping_inside', 70) : setting('shipping_outside', 130));
    }

    public function coupon(): ?Coupon
    {
        $code = session('coupon');

        return $code ? Coupon::usable()->where('code', $code)->first() : null;
    }

    /** Why a coupon cannot be used on this cart, or null when it can. */
    public function couponProblem(?Coupon $coupon, ?string $phone = null): ?string
    {
        if (! $coupon) {
            return __('This coupon is not valid.');
        }
        if ($this->subtotal() < $coupon->min_order) {
            return __('This coupon needs an order of at least :amount.', ['amount' => taka($coupon->min_order)]);
        }
        if ($coupon->per_customer_limit && ($phone || auth()->id())) {
            $used = Order::where('coupon_code', $coupon->code)->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q->when($phone, fn ($q) => $q->orWhere('phone', $phone))->when(auth()->id(), fn ($q, $id) => $q->orWhere('user_id', $id)))
                ->count();
            if ($used >= $coupon->per_customer_limit) {
                return __('You have already used this coupon.');
            }
        }

        return null;
    }

    public function discount(): float
    {
        $coupon = $this->coupon();

        return $coupon && ! $this->couponProblem($coupon) ? $coupon->discountFor($this->subtotal()) : 0;
    }

    public function summary(?string $district = null): array
    {
        $subtotal = $this->subtotal();
        $shipping = $this->shipping($district);
        $discount = $this->discount();

        return [
            'count' => $this->count(),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discount' => $discount,
            'total' => round($subtotal + $shipping - $discount, 2),
            'coupon' => $discount > 0 ? session('coupon') : null,
        ];
    }

    private function store(array $cart): void
    {
        session(['cart' => $cart]);
        $this->lines = null;
    }
}
