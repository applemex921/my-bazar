<?php

namespace App\Services\Payments;

use App\Models\CustomGateway;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * A payment company described by the admin. It fits every company that works in the usual way:
 * we ask for a payment link, the customer pays there, and we ask again whether it was paid.
 */
class Custom implements Gateway, ReturnsId
{
    use Keys;

    /** What the admin can write inside the data. */
    public const WORDS = ['{merchant_id}', '{password}', '{token}', '{amount}', '{reference}', '{order}', '{name}', '{phone}', '{email}', '{address}', '{city}', '{return_url}', '{cancel_url}', '{payment_id}'];

    public function __construct(private CustomGateway $row) {}

    public function configured(): bool
    {
        return $this->row->api_url && $this->row->check_url;
    }

    /** The id is asked for in the first answer, or read from the address when the customer comes back. */
    public function idName(): ?string
    {
        return str_starts_with((string) $this->row->id_path, '?') ? substr($this->row->id_path, 1) : null;
    }

    public function start(PaymentAttempt $attempt, Order $order): ?string
    {
        $words = $this->words($attempt, $order);
        $answer = $this->ask($this->row->api_url, 'post', $this->row->body, $words);
        $id = $this->row->id_path && ! $this->idName() ? data_get($answer, $this->row->id_path) : null;
        if (is_scalar($id) && $id !== '') {
            $attempt->update(['gateway_id' => mb_substr((string) $id, 0, 120)]);
        }

        return $this->link(data_get($answer, $this->row->link_path));
    }

    /** All four must fit: the good word, our own reference, the amount and a real answer. */
    public function verify(PaymentAttempt $attempt): ?array
    {
        $words = $this->words($attempt, $attempt->order);
        if (str_contains($this->row->check_url.$this->row->check_body, '{payment_id}') && ! $attempt->gateway_id) {
            return null;
        }
        $answer = $this->ask($this->row->check_url, $this->row->check_method, $this->row->check_body, $words);
        $status = data_get($answer, $this->row->status_path);
        $status = is_bool($status) ? ($status ? 'true' : 'false') : (is_scalar($status) ? (string) $status : '');
        $reference = data_get($answer, $this->row->reference_path);
        if (! is_scalar($reference) || (string) $reference !== $attempt->reference) {
            return null;
        }
        if ($attempt->isDirty()) {
            $attempt->save();
        }
        $amount = data_get($answer, $this->row->amount_path);
        if (strcasecmp($status, $this->row->status_value) !== 0 || ! is_numeric($amount)) {
            return null;
        }
        $transaction = $this->row->transaction_path ? data_get($answer, $this->row->transaction_path) : null;

        return ['amount' => (float) $amount, 'transaction' => is_scalar($transaction) && $transaction !== '' ? mb_substr((string) $transaction, 0, 100) : $attempt->reference];
    }

    private function words(PaymentAttempt $attempt, Order $order): array
    {
        $words = [
            '{merchant_id}' => (string) $this->row->merchant_id,
            '{password}' => (string) $this->row->password,
            '{token}' => '',
            '{amount}' => $this->money($attempt->amount),
            '{reference}' => $attempt->reference,
            '{order}' => $order->number,
            '{name}' => $order->name,
            '{phone}' => $order->phone,
            '{email}' => $order->email ?: 'customer@example.com',
            '{address}' => $order->address,
            '{city}' => $order->district,
            '{return_url}' => $this->back($attempt, 'return'),
            '{cancel_url}' => $this->back($attempt, 'cancel'),
            '{payment_id}' => (string) $attempt->gateway_id,
        ];
        if ($this->row->token_url && $this->row->token_path) {
            $token = data_get($this->ask($this->row->token_url, 'post', $this->row->token_body, $words, false), $this->row->token_path);
            $words['{token}'] = is_scalar($token) ? (string) $token : '';
        }

        return $words;
    }

    private function ask(string $url, string $method, ?string $body, array $words, bool $headers = true): array
    {
        $http = $headers ? $this->withHeaders($words) : Http::timeout(25)->acceptJson();
        $url = strtr($url, array_map(rawurlencode(...), $words));
        $data = $this->fill((array) json_decode((string) $body, true), $words);
        $response = match (true) {
            $method === 'get' => $http->get($url, $data ?: null),
            $this->row->format === 'form' => $http->asForm()->post($url, $data),
            default => $http->post($url, $data),
        };

        return (array) $response->json();
    }

    private function withHeaders(array $words): PendingRequest
    {
        $headers = [];
        foreach (preg_split('/\R/', (string) $this->row->headers) as $line) {
            [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
            if (trim($name) !== '' && trim($value) !== '') {
                $headers[trim($name)] = str_replace(["\r", "\n"], '', strtr(trim($value), $words));
            }
        }

        return Http::timeout(25)->acceptJson()->withHeaders($headers);
    }

    private function fill(array $data, array $words): array
    {
        array_walk_recursive($data, function (&$value) use ($words) {
            $value = is_string($value) ? strtr($value, $words) : $value;
        });

        return $data;
    }
}
