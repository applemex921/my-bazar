<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Http;

/** aamarPay hosted checkout. */
class AamarPay implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('aamarpay_store_id', 'aamarpay_signature');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = Http::timeout(25)->acceptJson()->post($this->host().'/jsonpost.php', [
            'store_id' => setting('aamarpay_store_id'),
            'signature_key' => $this->secret('aamarpay_signature'),
            'tran_id' => $attempt->reference,
            'amount' => $this->money($attempt->amount),
            'currency' => 'BDT',
            'desc' => 'Order '.$order->number,
            'cus_name' => $order->name,
            'cus_email' => $order->email ?: 'customer@example.com',
            'cus_phone' => $order->phone,
            'cus_add1' => $order->address,
            'cus_city' => $order->district,
            'cus_country' => 'Bangladesh',
            'success_url' => $this->back($attempt, 'success'),
            'fail_url' => $this->back($attempt, 'fail'),
            'cancel_url' => $this->back($attempt, 'cancel'),
            'opt_a' => $order->number,
            'type' => 'json',
        ])->json();

        return $this->link($data['payment_url'] ?? null);
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        $data = Http::timeout(25)->acceptJson()->get($this->host().'/api/v1/trxcheck/request.php', [
            'request_id' => $attempt->reference,
            'store_id' => setting('aamarpay_store_id'),
            'signature_key' => $this->secret('aamarpay_signature'),
            'type' => 'json',
        ])->json();
        if ((string) ($data['status_code'] ?? '') !== '2' || ($data['mer_txnid'] ?? '') !== $attempt->reference) {
            return null;
        }

        return ['amount' => (float) $data['amount'], 'transaction' => (string) ($data['pg_txnid'] ?? $attempt->reference)];
    }

    private function host(): string
    {
        return setting('aamarpay_live') ? 'https://secure.aamarpay.com' : 'https://sandbox.aamarpay.com';
    }
}
