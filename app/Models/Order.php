<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** The normal path of an order, in order. */
    public const STEPS = [
        'pending' => 'Order placed',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'packed' => 'Packed',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
    ];

    public const STATUSES = self::STEPS + ['cancelled' => 'Cancelled', 'returned' => 'Returned'];

    public const PAYMENT_METHODS = ['cod' => 'Cash On Delivery', 'online' => 'Online Payment', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank Transfer', 'eps' => 'EPS', 'bkash_online' => 'bKash online', 'shurjopay' => 'shurjoPay', 'aamarpay' => 'aamarPay', 'nagad_online' => 'Nagad online', 'paystation' => 'PayStation', 'portpos' => 'PortPos', 'uddoktapay' => 'UddoktaPay'];

    public const PAYMENT_STATUSES = ['unpaid' => 'Unpaid', 'review' => 'Needs checking', 'partial' => 'Partly paid', 'paid' => 'Paid', 'refunded' => 'Refunded'];

    public const FRAUD_STATUSES = ['clear' => 'Clear', 'suspicious' => 'Suspicious', 'fake' => 'Fake', 'genuine' => 'Verified genuine'];

    protected $guarded = ['id'];

    protected $casts = [
        'billing' => 'array',
        'risk_reasons' => 'array',
        'subtotal' => 'float',
        'shipping' => 'float',
        'discount' => 'float',
        'total' => 'float',
        'paid_amount' => 'float',
        'lat' => 'float',
        'lng' => 'float',
        'estimated_delivery' => 'date',
    ];

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Orders that count as sales. */
    public function scopeValid(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['cancelled', 'returned'])->where('fraud_status', '!=', 'fake');
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['cancelled', 'returned'], true);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function paymentLabel(): string
    {
        return $this->payment_label ?: __(self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method);
    }

    public function stepIndex(): int
    {
        $index = array_search($this->status, array_keys(self::STEPS), true);

        return $index === false ? -1 : $index;
    }

    public function advanceDue(): float
    {
        return round($this->total * $this->advance_percent / 100, 2);
    }

    public function due(): float
    {
        return round(max(0, $this->total - $this->paid_amount), 2);
    }

    public function fullAddress(): string
    {
        return implode(', ', array_filter([$this->address, $this->thana, $this->district]));
    }
}
