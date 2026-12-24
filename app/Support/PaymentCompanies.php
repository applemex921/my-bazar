<?php

namespace App\Support;

/** Recognises a payment company by the API address the admin pastes. */
class PaymentCompanies
{
    /** Part of the domain => [heading in Settings > Payment gateways, name] */
    private const DOMAINS = [
        'sslcommerz.com' => ['ssl', 'SSLCommerz'],
        'eps.com.bd' => ['eps', 'EPS (Easy Payment System)'],
        'bka.sh' => ['bkash_online', 'bKash'],
        'bkash.com' => ['bkash_online', 'bKash'],
        'mynagad.com' => ['nagad_online', 'Nagad'],
        'nagad.com.bd' => ['nagad_online', 'Nagad'],
        'shurjopayment.com' => ['shurjopay', 'shurjoPay'],
        'shurjopay.com.bd' => ['shurjopay', 'shurjoPay'],
        'aamarpay.com' => ['aamarpay', 'aamarPay'],
        'paystation.com.bd' => ['paystation', 'PayStation'],
        'portpos.com' => ['portpos', 'PortPos'],
        'portwallet.com' => ['portpos', 'PortPos'],
        'uddoktapay.com' => ['uddoktapay', 'UddoktaPay'],
    ];

    /** @return array{key: ?string, name: string, live: bool} key is null for a company the shop does not know */
    public static function find(string $url): array
    {
        $url = preg_match('~^https?://~i', $url) ? $url : 'https://'.$url;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $live = ! preg_match('/sandbox|\btest\b|staging|\buat\b/i', $host);
        foreach (self::DOMAINS as $domain => [$key, $name]) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return compact('key', 'name', 'live');
            }
        }
        if (preg_match('~/api/(checkout-v2|verify-payment)~i', $url)) {
            return ['key' => 'uddoktapay', 'name' => 'UddoktaPay', 'live' => $live];
        }

        return ['key' => null, 'name' => SmsCompanies::nameFrom($host), 'live' => $live];
    }
}
