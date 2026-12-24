<?php

namespace App\Services\Payments;

use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\Crypt;

/** Small helpers every gateway needs. */
trait Keys
{
    private function has(string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (! setting($key)) {
                return false;
            }
        }

        return true;
    }

    private function secret(string $key): string
    {
        return Crypt::decryptString(setting($key));
    }

    private function back(PaymentAttempt $attempt, string $result): string
    {
        return route('payment.back', [$attempt->gateway, $attempt->reference, $result]);
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function link(mixed $url): ?string
    {
        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }
}
