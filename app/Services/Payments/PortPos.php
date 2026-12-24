<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** PortPos (once PortWallet) invoice checkout, version 2: cards, mobile wallets and net banking. */
class PortPos implements Gateway
{
    use Keys;

    /** States that only follow a payment the customer really made. */
    private const PAID = ['ACCEPTED', 'REFUND_PENDING', 'REFUND_PROCESSING'];

    public function configured(): bool
    {
        return $this->has('portpos_app_key', 'portpos_secret_key');
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $data = $this->api()->post($this->host().'/payment/v2/invoice', [
            'order' => [
                'amount' => (float) $this->money($attempt->amount),
                'currency' => 'BDT',
                'redirect_url' => $this->back($attempt, 'return'),
                'reference' => $attempt->reference,
            ],
            'product' => ['name' => 'Order '.$order->number, 'description' => 'Order '.$order->number],
            'billing' => ['customer' => [
                'name' => mb_substr($order->name, 0, 50),
                'email' => $order->email ?: 'customer@example.com',
                'phone' => $order->phone,
                'address' => ['street' => mb_substr($order->address, 0, 200), 'city' => $order->district, 'state' => $order->district, 'zipcode' => '1000', 'country' => 'BD'],
            ]],
        ])->json();
        $invoice = (string) ($data['data']['invoice_id'] ?? '');
        if (strtolower((string) ($data['result'] ?? '')) !== 'success' || $invoice === '') {
            return null;
        }
        $attempt->update(['gateway_id' => $invoice]);

        return $this->link($data['data']['action']['url'] ?? null)
            ?? (setting('portpos_live') ? 'https://payment.portpos.com' : 'https://ppv2.portpos.com').'/v2/invoice/'.rawurlencode($invoice);
    }

    public function verify(PaymentAttempt $attempt): ?array
    {
        if (! $attempt->gateway_id) {
            return null;
        }
        $data = $this->api()->get($this->host().'/payment/v2/invoice/ipn/'.rawurlencode($attempt->gateway_id).'/'.$this->money($attempt->amount))->json();
        $invoice = $data['data'] ?? null;
        if (strtolower((string) ($data['result'] ?? '')) !== 'success' || ! is_array($invoice) || ($invoice['invoice_id'] ?? '') !== $attempt->gateway_id
            || ! in_array(strtoupper((string) ($invoice['order']['status'] ?? '')), self::PAID, true)) {
            return null;
        }

        return ['amount' => (float) ($invoice['order']['amount'] ?? 0), 'transaction' => $attempt->gateway_id];
    }

    private function api(): PendingRequest
    {
        $token = base64_encode(setting('portpos_app_key').':'.md5($this->secret('portpos_secret_key').now()->getTimestamp()));

        return Http::timeout(25)->acceptJson()->withToken($token);
    }

    private function host(): string
    {
        return setting('portpos_live') ? 'https://api.portpos.com' : 'https://api-sandbox.portpos.com';
    }
}
