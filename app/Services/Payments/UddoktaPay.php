<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** UddoktaPay, which runs on the shop owner's own payment address and also takes personal bKash, Nagad and Rocket numbers. */
class UddoktaPay implements Gateway, ReturnsId
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('uddoktapay_url', 'uddoktapay_key');
    }

    public function idName(): string
    {
        return 'invoice_id';
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = $this->api()->post($this->host().'/api/checkout-v2', [
            'full_name' => $order->name,
            'email' => $order->email ?: 'customer@example.com',
            'amount' => $this->money($attempt->amount),
            'metadata' => ['reference' => $attempt->reference, 'order' => $order->number],
            'redirect_url' => $this->back($attempt, 'return'),
            'return_type' => 'GET',
            'cancel_url' => $this->back($attempt, 'cancel'),
        ])->json();

        return ($data['status'] ?? false) ? $this->link($data['payment_url'] ?? null) : null;
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        if (! $attempt->gateway_id) {
            return null;
        }
        $data = $this->api()->post($this->host().'/api/verify-payment', ['invoice_id' => $attempt->gateway_id])->json();
        // The invoice number came from the address bar. Only one that was made for this payment counts.
        if (($data['metadata']['reference'] ?? '') !== $attempt->reference) {
            return null;
        }
        $attempt->save();

        return strtoupper((string) ($data['status'] ?? '')) === 'COMPLETED'
            ? ['amount' => (float) ($data['amount'] ?? 0), 'transaction' => (string) ($data['transaction_id'] ?? null ?: $attempt->gateway_id)]
            : null;
    }

    private function api(): PendingRequest
    {
        return Http::timeout(25)->acceptJson()->withHeaders(['RT-UDDOKTAPAY-API-KEY' => $this->secret('uddoktapay_key')]);
    }

    /** People paste the whole API address, so everything from /api on is cut off. */
    private function host(): string
    {
        return rtrim((string) preg_replace('~/api(/.*)?$~i', '', setting('uddoktapay_url')), '/');
    }
}
