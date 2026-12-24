<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Order;
use App\Models\Visit;

/**
 * Scores an order from 0 (nothing odd) to 100 (almost surely fake), with the reasons in words.
 */
class FraudDetector
{
    public const MEDIUM = 30;

    public const HIGH = 60;

    public function isBlocked(?string $phone, ?string $ip): bool
    {
        return Block::where(fn ($q) => $q->where('type', 'phone')->where('value', (string) $phone))
            ->orWhere(fn ($q) => $q->where('type', 'ip')->where('value', (string) $ip))
            ->exists();
    }

    /**
     * @param  array{name: string, phone: string, email: ?string, address: string, ip: ?string, visitor_id: ?string, quantity: int, total: float}  $order
     * @return array{score: int, reasons: array<int, string>}
     */
    public function score(array $order): array
    {
        $found = [];
        $day = now()->subDay();

        $subscriber = substr($order['phone'], 3);
        if (preg_match('/(\d)\1{5,}/', $subscriber) || str_contains('01234567890', $subscriber) || str_contains('09876543210', $subscriber)) {
            $found[] = [40, 'Phone number looks made up ('.$order['phone'].')'];
        }

        $bad = Order::where('phone', $order['phone'])->where(fn ($q) => $q->where('fraud_status', 'fake')->orWhereIn('status', ['cancelled', 'returned']))->count();
        if ($bad > 0) {
            $found[] = [min(60, 25 * $bad), "This phone has {$bad} earlier cancelled, returned or fake order(s)"];
        }

        $samePhone = Order::where('phone', $order['phone'])->where('created_at', '>=', $day)->count();
        if ($samePhone >= 2) {
            $found[] = [25, ($samePhone + 1).' orders from this phone in 24 hours'];
        }

        if ($order['ip'] && ! in_array($order['ip'], ['127.0.0.1', '::1'], true)) {
            $phones = Order::where('ip', $order['ip'])->where('created_at', '>=', $day)->where('phone', '!=', $order['phone'])->distinct()->count('phone');
            if ($phones >= 2) {
                $found[] = [30, ($phones + 1).' different phone numbers ordered from the same IP in 24 hours'];
            }
            if (Order::where('ip', $order['ip'])->where('fraud_status', 'fake')->exists()) {
                $found[] = [35, 'A fake order came from this IP before'];
            }
        }

        if ($order['visitor_id']) {
            if (Order::where('visitor_id', $order['visitor_id'])->where('fraud_status', 'fake')->exists()) {
                $found[] = [40, 'A fake order came from this browser before'];
            }
            $first = Visit::where('visitor_id', $order['visitor_id'])->min('created_at');
            if ($first && abs(now()->diffInSeconds($first)) < 20) {
                $found[] = [25, 'Ordered within 20 seconds of first opening the site'];
            }
        }

        if ($this->looksRandom($order['name'])) {
            $found[] = [25, 'Name does not look real ('.$order['name'].')'];
        }
        if (mb_strlen($order['address']) < 8 || $this->looksRandom($order['address'])) {
            $found[] = [20, 'Address is too short or unclear'];
        }
        if ($order['email'] && preg_match('/@(mailinator|tempmail|10minutemail|guerrillamail|yopmail|trashmail)\./i', $order['email'])) {
            $found[] = [30, 'Throw-away email address'];
        }
        if ($order['quantity'] >= 30) {
            $found[] = [20, 'Very large quantity ('.$order['quantity'].' pieces)'];
        }
        $limit = (float) setting('fraud_high_value', 20000);
        if ($order['total'] >= $limit && ! Order::where('phone', $order['phone'])->where('status', 'delivered')->exists()) {
            $found[] = [20, 'First order from this phone and above '.taka($limit)];
        }

        return [
            'score' => min(100, array_sum(array_column($found, 0))),
            'reasons' => array_column($found, 1),
        ];
    }

    public static function level(int $score): string
    {
        return $score >= self::HIGH ? 'high' : ($score >= self::MEDIUM ? 'medium' : 'low');
    }

    private function looksRandom(string $text): bool
    {
        $text = trim($text);
        if (mb_strlen($text) < 3 || preg_match('/(.)\1{3,}/u', $text) || preg_match('/^(test|asdf|qwer|abc|xyz|demo|fake)/i', $text)) {
            return true;
        }
        if (preg_match('/[^\x00-\x7F]/', $text)) {
            return false; // Bangla names have no Latin vowels to check.
        }

        return ! preg_match('/[aeiouy]/i', $text) || (bool) preg_match('/[bcdfghjklmnpqrstvwxz]{6,}/i', $text);
    }
}
