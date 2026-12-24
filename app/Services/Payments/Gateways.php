<?php

namespace App\Services\Payments;

use App\Models\BankAccount;
use App\Models\CustomGateway;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\PaymentMethod;
use App\Services\OrderService;
use App\Services\SslCommerz;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Every way to pay, in one place: what checkout shows, how a payment starts and how it is checked. */
class Gateways
{
    /** key => [class, name shown at checkout, setting that turns it on] */
    public const ALL = [
        'eps' => [Eps::class, 'EPS', 'eps_enabled'],
        'bkash_online' => [Bkash::class, 'bKash online', 'bkash_online_enabled'],
        'nagad_online' => [Nagad::class, 'Nagad online', 'nagad_online_enabled'],
        'shurjopay' => [ShurjoPay::class, 'shurjoPay', 'shurjopay_enabled'],
        'aamarpay' => [AamarPay::class, 'aamarPay', 'aamarpay_enabled'],
        'paystation' => [PayStation::class, 'PayStation', 'paystation_enabled'],
        'portpos' => [PortPos::class, 'PortPos', 'portpos_enabled'],
        'uddoktapay' => [UddoktaPay::class, 'UddoktaPay', 'uddoktapay_enabled'],
    ];

    /** The mobile wallets that always have a place at checkout: key => name */
    public const WALLETS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];

    public function __construct(private OrderService $orders) {}

    /** @return list<array{key: string, label: string, icon: string, logo: ?string, on: bool}> */
    public static function options(): array
    {
        $rows = [];
        foreach (self::ALL as $key => [, $name, $switch]) {
            if (setting($switch) && self::make($key)->configured()) {
                $rows[] = self::option($key, setting("{$key}_label", $name), 'credit-card');
            }
        }
        foreach (CustomGateway::where('is_active', true)->orderBy('sort')->orderBy('id')->get() as $row) {
            $rows[] = self::option("custom-{$row->id}", $row->name, 'credit-card', true, $row->logo);
        }
        $online = setting('online_enabled', '1') && app(SslCommerz::class)->configured();
        $first = [self::option('cod', 'Cash On Delivery', 'banknote', (bool) setting('cod_enabled', '1'))];
        if ($online || ! $rows) {
            $first[] = self::option('online', 'Online Payment', 'credit-card', $online);
        }

        $manual = PaymentMethod::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        foreach (self::WALLETS as $key => $name) {
            $on = setting("{$key}_enabled", '1') && setting("{$key}_number");
            // An empty box is only useful while nothing else takes this wallet.
            $taken = setting("{$key}_online_enabled") || $manual->contains(fn ($row) => str_contains(mb_strtolower($row->name), $key));
            if ($on || ! $taken && setting("{$key}_enabled", '1')) {
                $rows[] = self::option($key, $name, 'smartphone', (bool) $on, "images/pay/{$key}.svg");
            }
        }
        if (setting('bank_enabled', '1')) {
            $rows[] = self::option('bank', 'Bank Transfer', 'landmark', BankAccount::where('is_active', true)->exists());
        }

        return [...$first, ...$rows, ...$manual->map(fn ($row) => self::option("manual-{$row->id}", $row->name, 'smartphone', true, $row->logo))->all()];
    }

    /** What the customer needs to send money by hand, or null when the method is not of that kind. */
    public static function manual(string $method): ?object
    {
        if (isset(self::WALLETS[$method])) {
            $kind = setting("{$method}_type", 'Personal');

            return (object) ['name' => self::WALLETS[$method], 'number' => setting("{$method}_number"), 'kind' => $kind, 'instructions' => null, 'accounts' => null, 'action' => ['merchant' => 'Payment', 'agent' => 'Cash Out'][strtolower($kind)] ?? 'Send Money'];
        }
        if ($method === 'bank') {
            return (object) ['name' => 'Bank Transfer', 'number' => null, 'kind' => null, 'instructions' => setting('bank_note'), 'action' => null, 'accounts' => BankAccount::where('is_active', true)->orderBy('sort')->orderBy('id')->get()];
        }
        $row = preg_match('/^manual-(\d+)$/', $method, $found) ? PaymentMethod::find($found[1]) : null;

        return $row ? (object) ['name' => $row->name, 'number' => $row->number, 'kind' => $row->kind, 'instructions' => $row->instructions, 'accounts' => null, 'action' => null] : null;
    }

    /** The name of any method, also of one that was switched off since. */
    public static function label(string $method): string
    {
        if (preg_match('/^custom-(\d+)$/', $method, $found)) {
            return CustomGateway::whereKey($found[1])->value('name') ?? 'Online payment';
        }

        return Order::PAYMENT_METHODS[$method] ?? self::manual($method)?->name ?? $method;
    }

    public static function isGateway(string $method): bool
    {
        return isset(self::ALL[$method]) || str_starts_with($method, 'custom-');
    }

    public static function make(string $key): ?Gateway
    {
        if (isset(self::ALL[$key])) {
            return app(self::ALL[$key][0]);
        }
        $row = preg_match('/^custom-(\d+)$/', $key, $found) ? CustomGateway::find($found[1]) : null;

        return $row ? new Custom($row) : null;
    }

    public function start(Order $order, float $amount): ?string
    {
        $gateway = self::make($order->payment_method);
        if (! $gateway?->configured()) {
            return null;
        }
        $attempt = $order->attempts()->create([
            'gateway' => $order->payment_method,
            'reference' => strtoupper(substr($order->number, 0, 14)).strtoupper(Str::random(16)),
            'amount' => $amount,
        ]);

        return $gateway->start($attempt, $order);
    }

    /**
     * Asks the gateway about a payment and records it once. True when the money is in.
     *
     * @param  array<string, mixed>  $input  what came with the address, only used to find the payment at the gateway
     */
    public function settle(PaymentAttempt $attempt, array $input = []): bool
    {
        return Cache::lock('payment-'.$attempt->id, 60)->block(30, function () use ($attempt, $input) {
            $attempt->refresh();
            if ($attempt->status === 'paid') {
                return true;
            }
            try {
                $gateway = self::make($attempt->gateway);
                $id = $gateway instanceof ReturnsId && $gateway->idName() ? ($input[$gateway->idName()] ?? null) : null;
                if (! $attempt->gateway_id && is_string($id) && $id !== '' && strlen($id) <= 120) {
                    $attempt->gateway_id = $id;
                }
                $paid = $gateway?->verify($attempt);
            } catch (\Throwable $e) {
                Log::error("Payment check ({$attempt->gateway}): ".$e->getMessage());

                return false;
            }
            if (! $paid || $paid['amount'] <= 0) {
                return false;
            }
            $this->orders->recordPayment($attempt->order, $paid['amount'], $attempt->gateway, $paid['transaction']);
            $attempt->update(['status' => 'paid']);

            return true;
        });
    }

    /** Looks again at payments that never came back, for example when the browser was closed. */
    public function settleOpen(Order $order): bool
    {
        $done = false;
        foreach ($order->attempts()->where('status', 'pending')->where('created_at', '>', now()->subDays(3))->latest('id')->limit(5)->get() as $attempt) {
            $done = $this->settle($attempt) || $done;
        }

        return $done;
    }

    private static function option(string $key, string $label, string $icon, bool $on = true, ?string $logo = null): array
    {
        return compact('key', 'label', 'icon', 'logo', 'on');
    }
}
