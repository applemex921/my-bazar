<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\CustomGateway;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Visit;
use App\Services\CustomerMessenger;
use App\Services\OrderService;
use App\Services\Payments\Gateways;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->withSum('items', 'quantity')->latest('id')->paginate(20)->withQueryString(),
            'counts' => Order::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['items', 'payments', 'user', 'events' => fn ($q) => $q->with('user:id,name')->latest('id')]);

        return view('admin.orders.show', [
            'order' => $order,
            'methods' => self::methods(),
            'open' => $order->attempts()->where('status', 'pending')->latest('id')->first(),
            'history' => Order::where('phone', $order->phone)->whereKeyNot($order->id)->latest('id')->limit(10)->get(),
            'visits' => $order->visitor_id ? Visit::where('visitor_id', $order->visitor_id)->where('created_at', '<=', $order->created_at)->latest('id')->limit(15)->get() : collect(),
            'phoneBlocked' => Block::where('type', 'phone')->where('value', $order->phone)->exists(),
            'ipBlocked' => $order->ip && Block::where('type', 'ip')->where('value', $order->ip)->exists(),
        ]);
    }

    public function status(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'message' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:100'],
        ]);
        $this->orders->changeStatus($order, $data['status'], $data['message'] ?? null, $data['location'] ?? null, $request->user());

        return back()->with('ok', 'Order is now '.$order->statusLabel());
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'orders' => ['required', 'array', 'max:100'],
            'orders.*' => ['string'],
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ], ['orders.required' => 'Please tick at least one order.']);
        $orders = Order::whereIn('number', $data['orders'])->where('status', '!=', $data['status'])->get();
        foreach ($orders as $order) {
            $this->orders->changeStatus($order, $data['status'], by: $request->user());
        }

        return back()->with('ok', $orders->count().' order(s) changed to '.Order::STATUSES[$data['status']]);
    }

    /** Adds a line to the customer's tracking page without changing the status. */
    public function event(Request $request, Order $order)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:200'], 'location' => ['nullable', 'string', 'max:100']]);
        $order->events()->create($data + ['is_public' => $request->boolean('is_public'), 'user_id' => $request->user()->id]);

        return back()->with('ok', 'Update added');
    }

    public function update(Request $request, Order $order)
    {
        $request->merge(['phone' => bd_phone((string) $request->string('phone'))]);
        $order->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:250'],
            'district' => ['required', Rule::in(array_keys(config('locations')))],
            'thana' => ['nullable', 'string', 'max:60'],
            'courier' => ['nullable', 'string', 'max:100'],
            'courier_tracking' => ['nullable', 'string', 'max:100'],
            'estimated_delivery' => ['nullable', 'date'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('ok', 'Order saved');
    }

    public function addPayment(Request $request, Order $order)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'method' => ['required', Rule::in(array_keys(self::methods()))],
            'transaction_id' => ['nullable', 'string', 'max:100', 'unique:payments'],
        ]);
        $this->orders->recordPayment($order, (float) $data['amount'], $data['method'], $data['transaction_id'] ?? null);

        return back()->with('ok', 'Payment added');
    }

    /** For a payment whose customer closed the browser before coming back. */
    public function checkPayment(Order $order, Gateways $gateways)
    {
        return $gateways->settleOpen($order)
            ? back()->with('ok', 'The payment is in and has been added')
            : back()->with('error', 'The payment company says this payment is not done');
    }

    /** Writes to the customer: into the account when there is one, and by email. */
    public function message(Request $request, Order $order, CustomerMessenger $messenger)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $subject = 'About your order '.$order->number;
        if ($order->user && ! $order->user->isStaff()) {
            $mailed = $messenger->start($order->user, $subject, $data['body'], $request->user());

            return back()->with('ok', $mailed ? 'Message sent to the account and by email.' : 'Message sent to the account. It did not go by email.');
        }
        if ($order->email && $messenger->email($order->email, $subject, $data['body'])) {
            return back()->with('ok', 'Message sent by email.');
        }

        return back()->withInput()->with('error', 'This message could not be sent. The customer has no account and no working email, so please call '.$order->phone);
    }

    /** @return array<string, string> every method a payment can be written down with */
    private static function methods(): array
    {
        return Order::PAYMENT_METHODS
            + PaymentMethod::orderBy('sort')->get()->mapWithKeys(fn ($row) => ["manual-{$row->id}" => $row->name])->all()
            + CustomGateway::orderBy('sort')->get()->mapWithKeys(fn ($row) => ["custom-{$row->id}" => $row->name])->all();
    }

    /** Receipts lie outside the public folder. Only people who may check payments can open one. */
    public function receipt(Payment $payment)
    {
        abort_unless($payment->receipt && Storage::disk('receipts')->exists($payment->receipt), 404);
        $kind = pathinfo($payment->receipt, PATHINFO_EXTENSION);

        return Storage::disk('receipts')->response($payment->receipt, "receipt-{$payment->order->number}.{$kind}", [
            'Content-Type' => ['pdf' => 'application/pdf', 'png' => 'image/png', 'webp' => 'image/webp'][$kind] ?? 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function decidePayment(Request $request, Payment $payment)
    {
        $data = $request->validate(['status' => ['required', 'in:paid,rejected']]);
        $payment->update($data);
        $this->orders->refreshPayment($payment->order);

        return back()->with('ok', $data['status'] === 'paid' ? 'Payment accepted' : 'Payment rejected');
    }

    public function fraud(Request $request, Order $order)
    {
        $data = $request->validate(['fraud_status' => ['required', Rule::in(array_keys(Order::FRAUD_STATUSES))]]);
        $order->update($data);
        if ($data['fraud_status'] === 'fake' && ! $order->isClosed() && $order->status !== 'delivered') {
            $this->orders->changeStatus($order, 'cancelled', by: $request->user());
        }

        return back()->with('ok', 'Marked as '.Order::FRAUD_STATUSES[$data['fraud_status']]);
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->with('items')->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Order', 'Date', 'Name', 'Phone', 'Address', 'Products', 'Total', 'Paid', 'Payment', 'Status', 'Risk'], ',', '"', '');
            foreach ($query->lazy(200) as $order) {
                fputcsv($out, array_map($this->plain(...), [
                    $order->number, $order->created_at->format('Y-m-d H:i'), $order->name, $order->phone, $order->fullAddress(),
                    $order->items->map(fn ($item) => "{$item->name} x {$item->quantity}")->implode('; '),
                    $order->total, $order->paid_amount, $order->paymentLabel(), $order->statusLabel(), $order->risk_score,
                ]), ',', '"', '');
            }
            fclose($out);
        }, 'orders-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Customers type some of these cells, so none may start a spreadsheet formula. */
    private function plain(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function filtered(Request $request): Builder
    {
        $search = Str::limit(trim((string) $request->string('q')), 80, '');
        $day = function (string $key) use ($request): ?Carbon {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->string($key)) ? Carbon::parse((string) $request->string($key)) : null;
        };

        return Order::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->string('status')))
            ->when($request->filled('payment'), fn ($q) => $q->where('payment_status', (string) $request->string('payment')))
            ->when($day('from'), fn ($q, $from) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($day('to'), fn ($q, $to) => $q->where('created_at', '<=', $to->endOfDay()));
    }
}
