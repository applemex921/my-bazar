<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Real Google Search numbers from the Search Console API, read with a service account.
 */
class SearchConsole
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    public function configured(): bool
    {
        return setting('gsc_property') && setting('gsc_credentials');
    }

    /**
     * @return array{totals: array, previous: array, days: array, queries: array, pages: array, from: string, to: string}
     */
    public function report(int $days = 28): array
    {
        return Cache::remember("shop.gsc.{$days}", now()->addHours(3), function () use ($days) {
            $to = today()->subDays(2);
            $from = $to->copy()->subDays($days - 1);
            $before = $from->copy()->subDays($days);

            return [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'totals' => $this->rows($from, $to)[0] ?? null,
                'previous' => $this->rows($before, $from->copy()->subDay())[0] ?? null,
                'days' => $this->rows($from, $to, 'date', $days),
                'queries' => $this->rows($from, $to, 'query', 50),
                'pages' => $this->rows($from, $to, 'page', 25),
            ];
        });
    }

    public function forget(): void
    {
        foreach ([7, 28, 90] as $days) {
            Cache::forget("shop.gsc.{$days}");
        }
        Cache::forget('shop.gsc.token');
    }

    private function rows($from, $to, ?string $dimension = null, int $limit = 1): array
    {
        $response = Http::withToken($this->token())->timeout(20)->post(
            'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode(setting('gsc_property')).'/searchAnalytics/query',
            array_filter([
                'startDate' => $from->toDateString(),
                'endDate' => $to->toDateString(),
                'dimensions' => $dimension ? [$dimension] : null,
                'rowLimit' => $limit,
            ])
        );
        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?? 'Google answered with an error ('.$response->status().').');
        }

        return array_map(fn ($row) => [
            'key' => $row['keys'][0] ?? null,
            'clicks' => (int) $row['clicks'],
            'impressions' => (int) $row['impressions'],
            'ctr' => round($row['ctr'] * 100, 1),
            'position' => round($row['position'] ?? 0, 1),
        ], $response->json('rows') ?? []);
    }

    private function token(): string
    {
        return Cache::remember('shop.gsc.token', now()->addMinutes(50), function () {
            $account = json_decode(Crypt::decryptString(setting('gsc_credentials')), true);
            $encode = fn (string $data) => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
                'iss' => $account['client_email'],
                'scope' => self::SCOPE,
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => time(),
                'exp' => time() + 3600,
            ]));
            if (! @openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('The private key in the service account file could not be read.');
            }
            $response = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$encode($signature),
            ]);

            return $response->json('access_token') ?? throw new RuntimeException($response->json('error_description') ?? 'Google did not accept the service account.');
        });
    }
}
