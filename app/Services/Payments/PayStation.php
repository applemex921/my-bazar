<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Http;

/** PayStation hosted checkout: a merchant ID and a password are all it needs. */
class PayStation implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('paystation_merchant_id', 'paystation_password');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = Http::asForm()->timeout(25)->acceptJson()->post($this->host().'/initiate-payment', [
            'merchantId' => setting('paystation_merchant_id'),
            'password' => $this->secret('paystation_password'),
            'invoice_number' => $attempt->reference,
            'currency' => 'BDT',
            'payment_amount' => $this->money($attempt->amount),
            'reference' => $order->number,
            'cust_name' => $order->name,
            'cust_phone' => $order->phone,
            'cust_email' => $order->email ?: 'customer@example.com',
            'cust_address' => $order->address,
            'callback_url' => $this->back($attempt, 'return'),
            'checkout_items' => 'Order '.$order->number,
        ])->json();

        return (string) ($data['status_code'] ?? '') === '200' ? $this->link($data['payment_url'] ?? null) : null;
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        $answer = Http::timeout(25)->acceptJson()->withHeaders(['merchantId' => setting('paystation_merchant_id')])
            ->post($this->host().'/transaction-status', ['invoice_number' => $attempt->reference])->json();
        $data = $answer['data'] ?? null;
        if ((string) ($answer['status_code'] ?? '') !== '200' || ! is_array($data) || ($data['invoice_number'] ?? '') !== $attempt->reference
            || ! in_array(strtolower(trim((string) ($data['trx_status'] ?? ''))), ['success', 'successful'], true)) {
            return null;
        }

        return ['amount' => (float) ($data['request_amount'] ?? $data['payment_amount'] ?? 0), 'transaction' => (string) ($data['trx_id'] ?? null ?: $attempt->reference)];
    }

    private function host(): string
    {
        return setting('paystation_live') ? 'https://api.paystation.com.bd' : 'https://sandbox.paystation.com.bd';
    }
}
