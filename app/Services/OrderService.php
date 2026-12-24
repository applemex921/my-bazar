<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Referral;
use App\Models\User;
use App\Services\Payments\Gateways;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private Cart $cart, private FraudDetector $fraud) {}

    /**
     * Turns the cart into an order. Prices, stock and the coupon are all checked again here.
     *
     * @param  array<string, mixed>  $data  validated checkout input
     */
    public function place(array $data, ?User $user, ?string $ip, ?string $userAgent, ?string $visitorId): Order
    {
        if ($this->cart->lines()->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
        }
        if ($this->fraud->isBlocked($data['phone'], $ip)) {
            throw ValidationException::withMessages(['phone' => __('We could not take this order online. Please call us.')]);
        }

        $order = DB::transaction(function () use ($data, $user, $ip, $userAgent, $visitorId) {
            $lines = $this->cart->lines();
            foreach ($lines as $line) {
                $this->takeStock($line->product, $line->quantity);
            }

            $subtotal = $this->cart->subtotal();
            $shipping = $this->cart->shipping($data['district']);
            [$coupon, $discount] = $this->redeemCoupon($data['phone'], $subtotal);
            $total = round($subtotal + $shipping - $discount, 2);
            $risk = $this->fraud->score([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'ip' => $ip,
                'visitor_id' => $visitorId,
                'quantity' => (int) $lines->sum('quantity'),
                'total' => $total,
            ]);

            $order = Order::create([
                'number' => $this->newNumber(),
                'user_id' => $user?->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'district' => $data['district'],
                'thana' => $data['thana'] ?? null,
                'billing' => $data['billing'] ?? null,
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'discount' => $discount,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'payment_method' => $data['payment_method'],
                'payment_label' => isset(Order::PAYMENT_METHODS[$data['payment_method']]) ? null : Gateways::label($data['payment_method']),
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'location_accuracy' => $data['location_accuracy'] ?? null,
                'advance_percent' => $data['advance_percent'] ?? 0,
                'status' => 'pending',
                'estimated_delivery' => today()->addDays((int) ($data['district'] === setting('home_district', 'Dhaka') ? setting('days_inside', 2) : setting('days_outside', 4))),
                'ip' => $ip,
                'user_agent' => mb_substr((string) $userAgent, 0, 500),
                'visitor_id' => $visitorId,
                'risk_score' => $risk['score'],
                'risk_reasons' => $risk['reasons'],
                'fraud_status' => $risk['score'] >= FraudDetector::MEDIUM ? 'suspicious' : 'clear',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->name,
                    'image' => $line->product->image,
                    'price' => $line->product->price,
                    'quantity' => $line->quantity,
                    'combo' => $line->product->is_combo ? $line->product->comboBreakdown($line->quantity) : null,
                ]);
                $line->product->increment('sold', $line->quantity);
            }
            $order->events()->create(['status' => 'pending', 'message' => __('Your order has been placed.')]);
            $this->startReferral($order, $user);

            return $order;
        });

        $this->cart->clear();

        return $order;
    }

    public function changeStatus(Order $order, string $status, ?string $message = null, ?string $location = null, ?User $by = null): void
    {
        DB::transaction(function () use ($order, $status, $message, $location, $by) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $wasClosed = $order->isClosed();
            $closes = in_array($status, ['cancelled', 'returned'], true);

            if ($closes && ! $wasClosed) {
                $this->moveStock($order, 1);
            } elseif ($wasClosed && ! $closes) {
                $this->moveStock($order, -1);
            }

            $changes = ['status' => $status];
            if ($status === 'delivered' && $order->payment_method === 'cod') {
                $changes += ['payment_status' => 'paid', 'paid_amount' => $order->total];
                if ($order->due() > 0) {
                    Payment::create(['order_id' => $order->id, 'method' => 'cod', 'amount' => $order->due(), 'status' => 'paid']);
                }
            }
            $order->update($changes);
            $order->events()->create([
                'status' => $status,
                'message' => $message ?: $this->defaultMessage($status),
                'location' => $location,
                'user_id' => $by?->id,
            ]);
            $this->settleReferral($order, $status);
        });
        $order->refresh();
    }

    /** Adds a payment that has been checked. Hearing about the same transaction twice changes nothing. */
    public function recordPayment(Order $order, float $amount, string $method, ?string $transactionId = null): void
    {
        DB::transaction(function () use ($order, $amount, $method, $transactionId) {
            if ($transactionId && Payment::where('transaction_id', $transactionId)->exists()) {
                return;
            }
            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'status' => 'paid',
            ]);
            $this->refreshPayment($order);
        });
    }

    /** Works out the paid amount again from the payments on record. */
    public function refreshPayment(Order $order): void
    {
        $paid = (float) $order->payments()->where('status', 'paid')->sum('amount');
        $waiting = $order->payments()->where('status', 'pending')->exists();
        $order->update([
            'paid_amount' => $paid,
            'payment_status' => $paid >= $order->total && $paid > 0 ? 'paid' : ($waiting ? 'review' : ($paid > 0 ? 'partial' : 'unpaid')),
        ]);
    }

    private function takeStock(Product $product, int $quantity): void
    {
        $parts = $product->is_combo && $product->comboItems->isNotEmpty()
            ? $product->comboItems->mapWithKeys(fn ($item) => [$item->product_id => $item->quantity * $quantity])
            : collect([$product->id => $quantity]);

        foreach ($parts as $id => $needed) {
            if (! Product::whereKey($id)->where('stock', '>=', $needed)->decrement('stock', $needed)) {
                throw ValidationException::withMessages(['cart' => __(':name does not have enough stock. Please lower the quantity.', ['name' => $product->name])]);
            }
        }
    }

    private function moveStock(Order $order, int $direction): void
    {
        foreach ($order->items as $item) {
            $parts = $item->combo ? collect($item->combo)->pluck('quantity', 'product_id') : collect([$item->product_id => $item->quantity]);
            foreach ($parts as $id => $quantity) {
                Product::whereKey($id)->increment('stock', $direction * $quantity);
            }
        }
    }

    /** @return array{0: ?Coupon, 1: float} */
    private function redeemCoupon(string $phone, float $subtotal): array
    {
        $coupon = $this->cart->coupon();
        if (! session('coupon')) {
            return [null, 0.0];
        }
        if ($problem = $this->cart->couponProblem($coupon, $phone)) {
            session()->forget('coupon');
            throw ValidationException::withMessages(['coupon' => $problem]);
        }
        $taken = Coupon::whereKey($coupon->id)->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used', '<', 'usage_limit'))->increment('used');
        if (! $taken) {
            throw ValidationException::withMessages(['coupon' => __('This coupon has run out.')]);
        }

        return [$coupon, $coupon->discountFor($subtotal)];
    }

    private function newNumber(): string
    {
        do {
            $number = setting('order_prefix', 'MB').now()->format('ymd').strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (Order::where('number', $number)->exists());

        return $number;
    }

    private function startReferral(Order $order, ?User $user): void
    {
        if ($user?->referred_by) {
            Referral::create([
                'user_id' => $user->referred_by,
                'order_id' => $order->id,
                'buyer' => $user->name,
                'points' => (int) floor($order->subtotal * (float) setting('referral_percent', 1) / 100),
            ]);
        }
    }

    private function settleReferral(Order $order, string $status): void
    {
        $referral = Referral::where('order_id', $order->id)->first();
        if (! $referral) {
            return;
        }
        if ($status === 'delivered' && $referral->status !== 'added') {
            $referral->update(['status' => 'added']);
            User::whereKey($referral->user_id)->increment('reward_points', $referral->points);
        } elseif (in_array($status, ['cancelled', 'returned'], true) && $referral->status !== 'cancelled') {
            if ($referral->status === 'added') {
                User::whereKey($referral->user_id)->decrement('reward_points', $referral->points);
            }
            $referral->update(['status' => 'cancelled']);
        }
    }

    private function defaultMessage(string $status): string
    {
        return [
            'pending' => __('Your order is waiting to be confirmed.'),
            'confirmed' => __('Your order has been confirmed.'),
            'processing' => __('We are preparing your products.'),
            'packed' => __('Your parcel is packed and ready.'),
            'shipped' => __('Your parcel has been handed to the courier.'),
            'out_for_delivery' => __('The delivery person is on the way to you.'),
            'delivered' => __('Your order has been delivered. Thank you!'),
            'cancelled' => __('This order has been cancelled.'),
            'returned' => __('This order has been returned.'),
        ][$status];
    }
}
