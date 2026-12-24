<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * SSLCommerz hosted checkout. Needs the store id and password from the admin panel.
 */
class SslCommerz
{
    public function configured(): bool
    {
        return setting('ssl_store_id') && setting('ssl_store_password');
    }

    /** The address of the payment page, or null when the gateway refuses. */
    public function start(Order $order, float $amount): ?string
    {
        $response = Http::asForm()->timeout(20)->post($this->host().'/gwprocess/v4/api.php', [
            'store_id' => setting('ssl_store_id'),
            'store_passwd' => $this->password(),
            'total_amount' => number_format($amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $order->number.'-'.now()->format('His'),
            'value_a' => $order->number,
            'success_url' => route('payment.return', 'success'),
            'fail_url' => route('payment.return', 'fail'),
            'cancel_url' => route('payment.return', 'cancel'),
            'ipn_url' => route('payment.return', 'ipn'),
            'cus_name' => $order->name,
            'cus_email' => $order->email ?: 'customer@example.com',
            'cus_phone' => $order->phone,
            'cus_add1' => $order->address,
            'cus_city' => $order->district,
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => 'Order '.$order->number,
            'product_category' => 'Grocery',
            'product_profile' => 'general',
        ]);

        $url = $response->json('GatewayPageURL');

        return $response->json('status') === 'SUCCESS' && is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }

    /**
     * Asks SSLCommerz whether a payment is real. What the browser posts back is never trusted by itself.
     *
     * @return array{order: string, amount: float, transaction: string}|null
     */
    public function verify(string $validationId): ?array
    {
        $data = Http::timeout(20)->get($this->host().'/validator/api/validationserverAPI.php', [
            'val_id' => $validationId,
            'store_id' => setting('ssl_store_id'),
            'store_passwd' => $this->password(),
            'format' => 'json',
        ])->json();

        if (! in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true) || ($data['currency_type'] ?? 'BDT') !== 'BDT') {
            return null;
        }

        return ['order' => (string) ($data['value_a'] ?? ''), 'amount' => (float) $data['amount'], 'transaction' => (string) $data['tran_id']];
    }

    private function host(): string
    {
        return setting('ssl_live') ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';
    }

    private function password(): string
    {
        return Crypt::decryptString(setting('ssl_store_password'));
    }
}
