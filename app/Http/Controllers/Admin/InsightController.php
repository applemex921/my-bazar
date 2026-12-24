<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\ShopDemo;
use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\MissingPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Services\Insights;
use App\Services\SearchConsole;
use App\Services\SeoAuditor;
use App\Services\ShopMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InsightController extends Controller
{
    private const RANGES = [1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];

    public function __construct(private Insights $insights) {}

    public function dashboard(Request $request)
    {
        [$days, $from, $to] = $this->range($request, 30);
        $previous = [$from->copy()->subDays($days), $from->copy()->subSecond()];
        $sales = fn ($a, $b) => Order::valid()->whereBetween('created_at', [$a, $b])->toBase()->selectRaw('count(*) as orders, coalesce(sum(total), 0) as sales')->first();

        return view('admin.dashboard', [
            'days' => $days,
            'ranges' => self::RANGES,
            'now' => $sales($from, $to),
            'before' => $sales(...$previous),
            'visitors' => $this->insights->totals($from, $to)->visitors,
            'visitorsBefore' => $this->insights->totals(...$previous)->visitors,
            'online' => $this->insights->online(),
            'series' => $this->insights->salesByDay($days === 1 ? $from->copy()->subDays(6) : $from, $to),
            'statuses' => Order::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'latest' => Order::latest('id')->limit(8)->get(),
            'best' => DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', ['cancelled', 'returned'])
                ->selectRaw('order_items.name, max(order_items.image) as image, sum(order_items.quantity) as sold, sum(order_items.quantity * order_items.price) as sales')->groupBy('order_items.name')->orderByDesc('sales')->limit(5)->get(),
            'low' => Product::active()->where('is_combo', false)->where('stock', '<=', (int) setting('low_stock', 10))->orderBy('stock')->limit(5)->get(),
            'todo' => array_filter($this->insights->waiting(), fn ($key) => $request->user()->can(Insights::WAITING[$key]), ARRAY_FILTER_USE_KEY),
            'customers' => User::where('role', 'customer')->count(),
            'defaultPassword' => (string) setting('first_admin') === (string) $request->user()->id,
            'mailReady' => app(ShopMailer::class)->configured(),
            'demo' => app()->isLocal() || ShopDemo::exists() ? ShopDemo::exists() : null,
        ]);
    }

    /** What waits for an admin. The panel asks every minute to keep its badges fresh. */
    public function pulse(Request $request)
    {
        $user = $request->user();
        $waiting = array_filter($this->insights->waiting(), fn ($key) => $user->can(Insights::WAITING[$key]), ARRAY_FILTER_USE_KEY);

        return response()->json($waiting + ['last' => $user->can('orders.view') ? (int) Order::max('id') : 0]);
    }

    /** Adds or removes the made-up orders and visits. They can be added on a local computer only. */
    public function demo(Request $request)
    {
        if ($request->boolean('remove')) {
            ShopDemo::remove();

            return back()->with('ok', 'Demo data removed');
        }
        abort_unless(app()->isLocal(), 403);
        ShopDemo::remove();
        ShopDemo::fill();

        return back()->with('ok', 'Demo data added. Every demo order starts with DEMO.');
    }

    public function visitors(Request $request)
    {
        [$days, $from, $to] = $this->range($request, 7);
        $person = Str::isUuid((string) $request->string('person')) ? (string) $request->string('person') : null;

        return view('admin.visitors', [
            'days' => $days,
            'ranges' => self::RANGES,
            'totals' => $this->insights->totals($from, $to),
            'orders' => Order::whereBetween('created_at', [$from, $to])->whereNotNull('visitor_id')->distinct()->count('visitor_id'),
            'online' => $this->insights->online(),
            'series' => $this->insights->visitsByDay($days === 1 ? $from->copy()->subDays(6) : $from, $to),
            'hours' => $this->insights->visitsByHour($from, $to),
            'sources' => $this->insights->visitorsBy('source', $from, $to),
            'devices' => $this->insights->visitorsBy('device', $from, $to),
            'browsers' => $this->insights->visitorsBy('browser', $from, $to),
            'pages' => $this->insights->topPages($from, $to),
            'person' => $person,
            'visits' => Visit::when($person, fn ($q) => $q->where('visitor_id', $person), fn ($q) => $q->whereBetween('created_at', [$from, $to]))->latest('id')->simplePaginate(30)->withQueryString(),
        ]);
    }

    public function fraud(Request $request)
    {
        $tab = in_array($request->query('tab'), ['fake', 'genuine'], true) ? $request->query('tab') : 'suspicious';

        return view('admin.fraud', [
            'tab' => $tab,
            'orders' => Order::where('fraud_status', $tab)->latest('id')->paginate(20)->withQueryString(),
            'counts' => Order::toBase()->selectRaw('fraud_status, count(*) as total')->groupBy('fraud_status')->pluck('total', 'fraud_status'),
            'loss' => (float) Order::where('fraud_status', 'fake')->sum('total'),
            'repeat' => Order::toBase()->where('fraud_status', 'fake')->selectRaw('phone, max(name) as name, max(ip) as ip, count(*) as total, max(created_at) as latest')->groupBy('phone')->orderByDesc('total')->limit(10)->get(),
            'blocks' => Block::latest('id')->limit(200)->get(),
        ]);
    }

    public function block(Request $request)
    {
        $phone = $request->input('type') === 'phone';
        if ($phone) {
            $request->merge(['value' => bd_phone((string) $request->string('value'))]);
        }
        $data = $request->validate([
            'type' => ['required', 'in:phone,ip'],
            'value' => ['required', $phone ? 'string' : 'ip', Rule::notIn([$request->ip()])],
            'reason' => ['nullable', 'string', 'max:200'],
        ], ['value.required' => 'Please write a correct phone number or IP.', 'value.not_in' => 'This is your own IP.']);
        Block::updateOrCreate(['type' => $data['type'], 'value' => $data['value']], ['reason' => $data['reason'] ?? null]);

        return back()->with('ok', $data['value'].' is blocked. New orders from it will be refused.');
    }

    public function unblock(Block $block)
    {
        $block->delete();

        return back()->with('ok', $block->value.' is unblocked');
    }

    public function seo(Request $request, SeoAuditor $auditor, SearchConsole $google)
    {
        $days = in_array($request->integer('days'), [7, 28, 90], true) ? $request->integer('days') : 28;
        $report = $error = null;
        if ($google->configured()) {
            try {
                $report = $google->report($days);
            } catch (\Throwable $e) {
                report($e);
                $error = $e->getMessage();
            }
        }

        return view('admin.seo', ['audit' => $auditor->audit(), 'days' => $days, 'connected' => $google->configured(), 'report' => $report, 'error' => $error, 'missing' => MissingPage::orderByDesc('hits')->orderByDesc('updated_at')->limit(30)->get()]);
    }

    /** @return array{0: int, 1: Carbon, 2: Carbon} */
    private function range(Request $request, int $default): array
    {
        $days = array_key_exists($request->integer('days'), self::RANGES) ? $request->integer('days') : $default;

        return [$days, today()->subDays($days - 1), now()->endOfDay()];
    }
}
