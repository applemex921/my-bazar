<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Totals for the admin charts. Every query groups in the database, so large tables stay quick.
 */
class Insights
{
    /** @return array<string, array{orders: int, sales: float}> one entry per day, empty days included */
    public function salesByDay(Carbon $from, Carbon $to): array
    {
        $rows = Order::valid()->whereBetween('created_at', [$from, $to])->toBase()
            ->selectRaw('date(created_at) as day, count(*) as orders, sum(total) as sales')->groupBy('day')->get()->keyBy('day');

        return $this->eachDay($from, $to, fn ($day) => ['orders' => (int) ($rows[$day]->orders ?? 0), 'sales' => (float) ($rows[$day]->sales ?? 0)]);
    }

    /** @return array<string, array{visitors: int, views: int}> */
    public function visitsByDay(Carbon $from, Carbon $to): array
    {
        $rows = $this->visits($from, $to)->selectRaw('date(created_at) as day, count(*) as views, count(distinct visitor_id) as visitors')->groupBy('day')->get()->keyBy('day');

        return $this->eachDay($from, $to, fn ($day) => ['visitors' => (int) ($rows[$day]->visitors ?? 0), 'views' => (int) ($rows[$day]->views ?? 0)]);
    }

    /** @return array<int, int> page views for each hour, 0 to 23 */
    public function visitsByHour(Carbon $from, Carbon $to): array
    {
        $hour = match (DB::getDriverName()) {
            'sqlite' => "cast(strftime('%H', created_at) as integer)",
            'pgsql' => 'extract(hour from created_at)',
            default => 'hour(created_at)',
        };
        $rows = $this->visits($from, $to)->selectRaw("{$hour} as hour, count(distinct visitor_id) as total")->groupBy('hour')->pluck('total', 'hour');

        return array_map(fn ($h) => (int) ($rows[$h] ?? 0), range(0, 23));
    }

    /** @return array<string, int> */
    public function visitorsBy(string $column, Carbon $from, Carbon $to, int $limit = 6): array
    {
        abort_unless(in_array($column, ['source', 'device', 'browser', 'os'], true), 500);

        return $this->visits($from, $to)->selectRaw("{$column} as name, count(distinct visitor_id) as total")->groupBy($column)->orderByDesc('total')->limit($limit)->pluck('total', 'name')->map(fn ($n) => (int) $n)->all();
    }

    public function topPages(Carbon $from, Carbon $to)
    {
        return $this->visits($from, $to)->selectRaw('path, max(title) as title, count(*) as views, count(distinct visitor_id) as visitors, avg(seconds) as seconds')->groupBy('path')->orderByDesc('views')->limit(10)->get();
    }

    public function totals(Carbon $from, Carbon $to): object
    {
        return $this->visits($from, $to)->selectRaw('count(*) as views, count(distinct visitor_id) as visitors, coalesce(sum(seconds), 0) as seconds')->first();
    }

    /** People with a page open in the last five minutes. */
    public function online(): int
    {
        return Visit::where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor_id');
    }

    /** @return array<string, int> work that waits for an admin */
    /** Which permission a person needs to see each number of waiting(). */
    public const WAITING = ['pending' => 'orders.view', 'payments' => 'orders.payments', 'suspicious' => 'fraud', 'reviews' => 'reviews', 'tickets' => 'support'];

    public function waiting(): array
    {
        return [
            'pending' => Order::where('status', 'pending')->count(),
            'payments' => Order::where('payment_status', 'review')->count(),
            'suspicious' => Order::where('fraud_status', 'suspicious')->count(),
            'reviews' => Review::where('is_approved', false)->count(),
            'tickets' => Ticket::where('status', 'open')->count(),
        ];
    }

    private function visits(Carbon $from, Carbon $to)
    {
        return Visit::toBase()->whereBetween('created_at', [$from, $to]);
    }

    private function eachDay(Carbon $from, Carbon $to, callable $value): array
    {
        $days = [];
        for ($day = $from->copy()->startOfDay(); $day <= $to; $day->addDay()) {
            $days[$day->toDateString()] = $value($day->toDateString());
        }

        return $days;
    }
}
