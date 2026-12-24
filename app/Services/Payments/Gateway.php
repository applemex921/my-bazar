<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;

/** An online payment company. To add another one: write this class for it, then list it in Gateways. */
interface Gateway
{
    /** All the keys from Settings > Payment gateways are filled in. */
    public function configured(): bool;

    /** The address of the payment page, or null when the gateway refuses. May save its own id on the attempt. */
    public function start(PaymentAttempt $attempt, Order $order): ?string;

    /**
     * Asks the gateway itself whether this payment is real.
     *
     * @return array{amount: float, transaction: string}|null
     */
    public function verify(PaymentAttempt $attempt): ?array;
}
