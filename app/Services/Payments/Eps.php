<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * EPS (Easy Payment System) hosted checkout. Follows the sample code at github.com/EPS-PG: every call is
 * signed with x-hash, an HMAC of the username (token) or of our own transaction id (the other calls).
 */
class Eps implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('eps_merchant_id', 'eps_store_id', 'eps_username', 'eps_password', 'eps_hash_key');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = $this->signed($attempt->reference)->post($this->host().'/v1/EPSEngine/InitializeEPS', [
            'merchantId' => setting('eps_merchant_id'),
            'storeId' => setting('eps_store_id'),
            'CustomerOrderId' => $order->number.'-'.$attempt->id,
            'merchantTransactionId' => $attempt->reference,
            'transactionTypeId' => 1,
            'financialEntityId' => 0,
            'transitionStatusId' => 0,
            'totalAmount' => $attempt->amount,
            'ipAddress' => request()->ip(),
            'version' => '1',
            'successUrl' => $this->back($attempt, 'success'),
            'failUrl' => $this->back($attempt, 'fail'),
            'cancelUrl' => $this->back($attempt, 'cancel'),
            'customerName' => $order->name,
            'customerEmail' => $order->email ?: 'customer@example.com',
            'CustomerAddress' => $order->address,
            'CustomerCity' => $order->thana ?: $order->district,
            'CustomerState' => $order->district,
            'CustomerPostcode' => '1000',
            'CustomerCountry' => 'BD',
            'CustomerPhone' => $order->phone,
            'ValueA' => $order->number,
            'ShippingMethod' => 'NO',
            'NoOfItem' => '1',
            'ProductName' => 'Order '.$order->number,
            'ProductProfile' => 'general',
            'ProductCategory' => 'general',
            'ProductList' => [],
        ])->json();

        return $this->link($data['RedirectURL'] ?? null);
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        // EPS answers 404 for a moment after a payment, before it knows about it.
        for ($try = 0; $try < 3; $try++) {
            $response = $this->signed($attempt->reference)->get($this->host().'/v1/EPSEngine/CheckMerchantTransactionStatus', ['merchantTransactionId' => $attempt->reference]);
            if ($response->status() !== 404) {
                break;
            }
            usleep(app()->runningUnitTests() ? 0 : 1_200_000);
        }
        $data = $response->successful() ? (array) $response->json() : [];
        $data = array_change_key_case($data + (array) ($data['data'] ?? []));
        $status = strtolower((string) ($data['status'] ?? $data['transactionstatus'] ?? ''));
        if (! in_array($status, ['success', 'successful', 'completed'], true) || ($data['merchanttransactionid'] ?? $attempt->reference) !== $attempt->reference) {
            return null;
        }

        return ['amount' => (float) ($data['totalamount'] ?? 0), 'transaction' => 'EPS-'.($data['epstransactionid'] ?? $attempt->reference)];
    }

    /** Asks for a token. Also used by the "Test the keys" button. */
    public function token(): string
    {
        $data = $this->http(setting('eps_username'))->post($this->host().'/v1/Auth/GetToken', [
            'userName' => setting('eps_username'),
            'password' => $this->secret('eps_password'),
        ])->json();

        return ! empty($data['token']) ? (string) $data['token'] : throw new \RuntimeException('EPS refused the username, password or hash key. '.($data['errorMessage'] ?? ''));
    }

    private function signed(string $value): PendingRequest
    {
        return $this->http($value)->withToken($this->token());
    }

    private function http(string $value): PendingRequest
    {
        return Http::timeout(25)->acceptJson()->withHeaders(['x-hash' => base64_encode(hash_hmac('sha512', $value, $this->secret('eps_hash_key'), true))]);
    }

    private function host(): string
    {
        return setting('eps_live') ? 'https://pgapi.eps.com.bd' : 'https://sandboxpgapi.eps.com.bd';
    }
}
