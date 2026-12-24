<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Http;

/** shurjoPay hosted checkout (v2.1). */
class ShurjoPay implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('shurjopay_username', 'shurjopay_password', 'shurjopay_prefix');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $login = $this->login();
        $data = Http::timeout(25)->acceptJson()->withToken($login['token'])->post($this->host().'/secret-pay', [
            'prefix' => setting('shurjopay_prefix'),
            'token' => $login['token'],
            'store_id' => $login['store_id'],
            'return_url' => $this->back($attempt, 'return'),
            'cancel_url' => $this->back($attempt, 'cancel'),
            'amount' => $this->money($attempt->amount),
            'order_id' => $attempt->reference,
            'currency' => 'BDT',
            'customer_name' => $order->name,
            'customer_address' => $order->address,
            'customer_email' => $order->email ?: 'customer@example.com',
            'customer_phone' => $order->phone,
            'customer_city' => $order->district,
            'customer_country' => 'Bangladesh',
            'client_ip' => request()->ip(),
            'value1' => $order->number,
        ])->json();
        if (empty($data['sp_order_id'])) {
            return null;
        }
        $attempt->update(['gateway_id' => $data['sp_order_id']]);

        return $this->link($data['checkout_url'] ?? null);
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        if (! $attempt->gateway_id) {
            return null;
        }
        $data = Http::timeout(25)->acceptJson()->withToken($this->login()['token'])->post($this->host().'/verification', ['order_id' => $attempt->gateway_id])->json();
        $data = $data[0] ?? $data;
        if ((string) ($data['sp_code'] ?? '') !== '1000' || ($data['customer_order_id'] ?? $attempt->reference) !== $attempt->reference) {
            return null;
        }

        return ['amount' => (float) $data['amount'], 'transaction' => (string) ($data['bank_trx_id'] ?? null ?: $attempt->gateway_id)];
    }

    /** @return array{token: string, store_id: string} */
    public function login(): array
    {
        $data = Http::timeout(25)->acceptJson()->post($this->host().'/get_token', ['username' => setting('shurjopay_username'), 'password' => $this->secret('shurjopay_password')])->json();
        if (empty($data['token']) || empty($data['store_id'])) {
            throw new \RuntimeException('shurjoPay refused the username or password. '.($data['message'] ?? ''));
        }

        return ['token' => (string) $data['token'], 'store_id' => (string) $data['store_id']];
    }

    private function host(): string
    {
        return (setting('shurjopay_live') ? 'https://engine.shurjopayment.com' : 'https://sandbox.shurjopayment.com').'/api';
    }
}
