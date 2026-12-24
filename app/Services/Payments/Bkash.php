<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** bKash tokenized checkout (v1.2.0-beta). Needs a bKash merchant account with API keys. */
class Bkash implements Gateway
{
    use Keys;

    public function configured(): bool
    {
        return $this->has('bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = $this->http()->post($this->host().'/create', [
            'mode' => '0011',
            'payerReference' => $order->phone,
            'callbackURL' => $this->back($attempt, 'return'),
            'amount' => $this->money($attempt->amount),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $attempt->reference,
        ])->json();
        if (empty($data['paymentID'])) {
            return null;
        }
        $attempt->update(['gateway_id' => $data['paymentID']]);

        return $this->link($data['bkashURL'] ?? null);
    }

    /** The money moves only when we "execute". If that was done already, or got no answer, we ask for the state. */
    public function verify(PaymentAttempt $attempt): ?array
    {
        if (! $attempt->gateway_id) {
            return null;
        }
        try {
            $data = $this->http()->post($this->host().'/execute', ['paymentID' => $attempt->gateway_id])->json();
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $data = [];
        }
        if (($data['transactionStatus'] ?? '') !== 'Completed') {
            $data = $this->http()->post($this->host().'/payment/status', ['paymentID' => $attempt->gateway_id])->json();
        }
        if (($data['transactionStatus'] ?? '') !== 'Completed' || ($data['paymentID'] ?? '') !== $attempt->gateway_id || empty($data['trxID'])) {
            return null;
        }

        return ['amount' => (float) $data['amount'], 'transaction' => (string) $data['trxID']];
    }

    /** bKash allows only a few tokens an hour, so one is kept (encrypted) while it works. */
    public function token(bool $fresh = false): string
    {
        $key = 'bkash-token-'.sha1(setting('bkash_app_key').setting('bkash_username').$this->host());
        if (! $fresh && ($saved = Cache::get($key))) {
            return Crypt::decryptString($saved);
        }
        $data = Http::timeout(25)->acceptJson()->withHeaders(['username' => setting('bkash_username'), 'password' => $this->secret('bkash_password')])
            ->post($this->host().'/token/grant', ['app_key' => setting('bkash_app_key'), 'app_secret' => $this->secret('bkash_app_secret')])->json();
        if (empty($data['id_token'])) {
            throw new \RuntimeException('bKash refused the keys. '.($data['statusMessage'] ?? $data['msg'] ?? ''));
        }
        Cache::put($key, Crypt::encryptString($data['id_token']), max(60, (int) ($data['expires_in'] ?? 3600) - 300));

        return $data['id_token'];
    }

    private function http(): PendingRequest
    {
        return Http::timeout(30)->acceptJson()->withHeaders(['Authorization' => $this->token(), 'X-APP-Key' => setting('bkash_app_key')]);
    }

    private function host(): string
    {
        return (setting('bkash_live') ? 'https://tokenized.pay.bka.sh' : 'https://tokenized.sandbox.bka.sh').'/v1.2.0-beta/tokenized/checkout';
    }
}
