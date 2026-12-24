<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Nagad merchant checkout. Both sides lock their messages with RSA keys. */
class Nagad implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('nagad_online_merchant_id', 'nagad_online_public_key', 'nagad_online_private_key');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $merchant = setting('nagad_online_merchant_id');
        $number = $this->number($attempt);
        $time = now('Asia/Dhaka')->format('YmdHis');
        $first = ['merchantId' => $merchant, 'datetime' => $time, 'orderId' => $number, 'challenge' => bin2hex(random_bytes(20))];
        $answer = $this->api()->post($this->host()."/check-out/initialize/{$merchant}/{$number}?locale=EN", ['dateTime' => $time] + $this->seal($first))->json();
        $opened = $this->open((string) ($answer['sensitiveData'] ?? ''));
        if (empty($opened['paymentReferenceId'])) {
            throw new \RuntimeException('Nagad refused the payment. '.($answer['message'] ?? ''));
        }
        $attempt->update(['gateway_id' => $opened['paymentReferenceId']]);

        $second = ['merchantId' => $merchant, 'orderId' => $number, 'amount' => $this->money($attempt->amount), 'currencyCode' => '050', 'challenge' => $opened['challenge'] ?? ''];
        $data = $this->api()->post($this->host().'/check-out/complete/'.rawurlencode($attempt->gateway_id), $this->seal($second) + [
            'merchantCallbackURL' => $this->back($attempt, 'return'),
            'additionalMerchantInfo' => ['order' => $order->number],
        ])->json();

        return $this->link($data['callBackUrl'] ?? null);
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        if (! $attempt->gateway_id) {
            return null;
        }
        $data = $this->api()->get($this->host().'/verify/payment/'.rawurlencode($attempt->gateway_id))->json();
        if (strtolower((string) ($data['status'] ?? '')) !== 'success' || ($data['orderId'] ?? '') !== $this->number($attempt)) {
            return null;
        }

        return ['amount' => (float) ($data['amount'] ?? 0), 'transaction' => (string) ($data['issuerPaymentRefNo'] ?? null ?: $attempt->gateway_id)];
    }

    /** Nagad takes 5 to 20 letters and digits, so our longer reference is made short in a way that never changes. */
    private function number(PaymentAttempt $attempt): string
    {
        return 'N'.strtoupper(substr(hash('sha256', $attempt->reference), 0, 18));
    }

    private function seal(array $data): array
    {
        $text = json_encode($data, JSON_UNESCAPED_SLASHES);
        if (! openssl_public_encrypt($text, $locked, $this->key('nagad_online_public_key', 'PUBLIC'), OPENSSL_PKCS1_PADDING)
            || ! openssl_sign($text, $signature, $this->key('nagad_online_private_key', 'PRIVATE'), OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('A Nagad key is not correct.');
        }

        return ['sensitiveData' => base64_encode($locked), 'signature' => base64_encode($signature)];
    }

    private function open(string $locked): array
    {
        if ($locked === '' || ! openssl_private_decrypt((string) base64_decode($locked), $text, $this->key('nagad_online_private_key', 'PRIVATE'), OPENSSL_PKCS1_PADDING)) {
            return [];
        }

        return json_decode($text, true) ?: [];
    }

    /** Nagad gives the keys as one long line, without the BEGIN and END lines that PHP needs. */
    private function key(string $setting, string $kind): \OpenSSLAsymmetricKey
    {
        $text = trim($this->secret($setting));
        $body = chunk_split((string) preg_replace('/\s+/', '', $text), 64, "\n");
        $forms = str_contains($text, '-----BEGIN') ? [$text] : array_map(fn ($label) => "-----BEGIN {$label}-----\n{$body}-----END {$label}-----", ["{$kind} KEY", "RSA {$kind} KEY"]);
        foreach ($forms as $form) {
            $key = $kind === 'PUBLIC' ? openssl_pkey_get_public($form) : openssl_pkey_get_private($form);
            if ($key) {
                return $key;
            }
        }
        throw new \RuntimeException("The Nagad {$kind} key cannot be read. Paste it again without changes.");
    }

    private function api(): PendingRequest
    {
        return Http::timeout(25)->acceptJson()->withHeaders(['X-KM-Api-Version' => 'v-0.2.0', 'X-KM-IP-V4' => request()->ip(), 'X-KM-Client-Type' => 'PC_WEB']);
    }

    private function host(): string
    {
        return setting('nagad_online_live') ? 'https://api.mynagad.com/api/dfs' : 'https://sandbox-ssl.mynagad.com/remote-payment-gateway-1.0/api/dfs';
    }
}
