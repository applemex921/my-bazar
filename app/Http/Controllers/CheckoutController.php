<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ManualPaymentRequest;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\Cart;
use App\Services\InvoicePdf;
use App\Services\OrderService;
use App\Services\Payments\Gateways;
use App\Services\SslCommerz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show(Cart $cart)
    {
        $saved = auth()->user()?->addresses()->orderByDesc('is_default')->first();

        return view('shop.checkout', ['cart' => $cart, 'summary' => $cart->summary($saved?->district), 'saved' => $saved, 'methods' => Gateways::options()]);
    }

    public function store(CheckoutRequest $request, OrderService $orders)
    {
        $order = $orders->place($request->safe()->except('agree'), $request->user(), $request->ip(), $request->userAgent(), $request->attributes->get('visitor'));

        return response()->json(['redirect' => $order->payment_method === 'cod' ? self::link('order.confirmed', $order) : self::link('order.pay', $order)]);
    }

    public function confirmed(Order $order)
    {
        return view('shop.confirmed', ['order' => $order->load('items')]);
    }

    public function invoice(Order $order, InvoicePdf $pdf)
    {
        return $pdf->download($order);
    }

    public function pay(Order $order, Gateways $gateways)
    {
        if (! $order->isClosed() && $gateways->settleOpen($order)) {
            $order->refresh();
        }
        if ($order->isClosed() || $order->paid_amount >= $order->advanceDue() || $order->payment_status === 'review') {
            return redirect(self::link('order.confirmed', $order));
        }

        return view('shop.pay', ['order' => $order, 'manual' => Gateways::manual($order->payment_method)]);
    }

    /** Money sent by hand (bKash, Nagad, Rocket, bank): the customer tells what was sent, an admin checks it. */
    public function submitManual(ManualPaymentRequest $request, Order $order, OrderService $orders)
    {
        $receipt = $request->file('receipt');
        $order->payments()->create([
            'method' => $order->payment_method,
            'amount' => round($order->advanceDue() - $order->paid_amount, 2),
            'status' => 'pending',
            'sender' => $request->validated('sender'),
            'transaction_id' => $request->validated('transaction_id'),
            'sent_to' => $request->account()?->summary(),
            // The name comes from us and the ending from the content of the file, never from the customer.
            'receipt' => $receipt?->storeAs('', $order->number.'-'.Str::lower(Str::random(20)).'.'.$receipt->extension(), 'receipts'),
        ]);
        $orders->refreshPayment($order);

        return redirect(self::link('order.confirmed', $order))->with('ok', __('Payment details received. We will check them soon.'));
    }

    public function startOnline(Order $order, SslCommerz $ssl, Gateways $gateways)
    {
        $isSsl = $order->payment_method === 'online' && $ssl->configured();
        abort_unless(($isSsl || Gateways::isGateway($order->payment_method)) && ! $order->isClosed(), 404);
        $amount = round($order->advanceDue() - $order->paid_amount, 2);
        if ($amount <= 0) {
            return redirect(self::link('order.confirmed', $order));
        }
        try {
            $url = $isSsl ? $ssl->start($order, $amount) : $gateways->start($order, $amount);
        } catch (\Throwable $e) {
            Log::error("Payment start ({$order->payment_method}): ".$e->getMessage());
            $url = null;
        }

        return $url ? redirect()->away($url) : back()->with('error', __('The payment page could not be opened. Please try again.'));
    }

    /** SSLCommerz sends the customer (and its own server notice) back here. */
    public function paymentReturn(Request $request, string $result, SslCommerz $gateway, OrderService $orders)
    {
        $order = Order::where('number', (string) $request->string('value_a'))->first();
        abort_unless($order && $gateway->configured(), 404);

        if (in_array($result, ['success', 'ipn'], true) && $request->filled('val_id')) {
            $payment = $gateway->verify((string) $request->string('val_id'));
            if ($payment && $payment['order'] === $order->number) {
                $orders->recordPayment($order, $payment['amount'], 'online', $payment['transaction']);
            }
        }
        if ($result === 'ipn') {
            return response('OK');
        }

        return $order->fresh()->paid_amount > 0
            ? redirect(self::link('order.confirmed', $order), 303)->with('ok', __('Payment received. Thank you!'))
            : redirect(self::link('order.pay', $order), 303)->with('error', __('The payment was not completed.'));
    }

    /** Every other gateway comes back here. What the address says is never trusted: we ask the gateway. */
    public function gatewayBack(Request $request, string $gateway, PaymentAttempt $attempt, string $result, Gateways $gateways)
    {
        abort_unless($attempt->gateway === $gateway, 404);
        $paid = $gateways->settle($attempt, $request->all());
        $order = $attempt->order;

        return $paid
            ? redirect(self::link('order.confirmed', $order), 303)->with('ok', __('Payment received. Thank you!'))
            : redirect(self::link('order.pay', $order), 303)->with('error', $result === 'cancel' ? __('You cancelled the payment. You can try again.') : __('The payment was not completed. If money was taken, it will show here in a few minutes.'));
    }

    /** Order pages hold personal details, so their links are signed. */
    public static function link(string $route, Order $order): string
    {
        return URL::signedRoute($route, $order);
    }
}
