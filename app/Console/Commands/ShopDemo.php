<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use App\Models\Visit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ShopDemo extends Command
{
    protected $signature = 'shop:demo {--remove : Delete the demo orders and visits again}';

    protected $description = 'Fills the admin charts with made-up orders and visits, marked DEMO, to try the panel';

    public const PREFIX = 'DEMO';

    public function handle(): int
    {
        self::remove();
        if ($this->option('remove')) {
            $this->components->info('Demo orders and visits removed.');

            return self::SUCCESS;
        }
        self::fill();
        $this->components->info('Demo orders and visits added. Remove them with: php artisan shop:demo --remove');

        return self::SUCCESS;
    }

    public static function exists(): bool
    {
        return Order::where('number', 'like', self::PREFIX.'%')->exists();
    }

    public static function remove(): void
    {
        DB::transaction(function () {
            Order::where('number', 'like', self::PREFIX.'%')->delete();
            Visit::where('visitor_id', 'like', 'demo-%')->delete();
        });
    }

    public static function fill(): void
    {
        DB::transaction(function () {
            $products = Product::active()->where('is_combo', false)->limit(40)->get();
            $districts = ['Dhaka', 'Dhaka', 'Dhaka', 'Chattogram', 'Gaibandha', 'Sylhet', 'Khulna', 'Rajshahi'];
            $statuses = ['delivered', 'delivered', 'delivered', 'delivered', 'shipped', 'confirmed', 'processing', 'cancelled'];
            for ($i = 1; $i <= 70; $i++) {
                $days = (int) floor((70 - $i) * 29 / 69); // oldest first, so the newest order has the highest number
                $at = now()->subDays($days)->setTime(random_int(8, 22), random_int(0, 59));
                $at = $at->isFuture() ? now()->subMinutes(random_int(1, 50)) : $at;
                $status = $days < 2 ? 'pending' : $statuses[array_rand($statuses)];
                $lines = $products->random(random_int(1, 3));
                $subtotal = $lines->sum('price');
                $district = $districts[array_rand($districts)];
                $shipping = $district === 'Dhaka' ? 70 : 130;
                $fake = $i % 14 === 0;
                $order = new Order([
                    'number' => self::PREFIX.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'name' => "Demo Customer {$i}", 'phone' => $fake ? '01700000000' : '01'.random_int(3, 9).str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                    'address' => "Demo address, road {$i}", 'district' => $district, 'subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping,
                    'payment_method' => 'cod', 'payment_status' => $status === 'delivered' ? 'paid' : 'unpaid', 'paid_amount' => $status === 'delivered' ? $subtotal + $shipping : 0,
                    'status' => $status, 'ip' => '203.0.113.'.random_int(1, 250), 'visitor_id' => 'demo-'.random_int(1, 400),
                    'risk_score' => $fake ? 65 : 0, 'risk_reasons' => $fake ? ['Demo: phone number looks made up (01700000000)', 'Demo: several orders from this phone in 24 hours'] : [], 'fraud_status' => $fake ? 'suspicious' : 'clear',
                ]);
                $order->created_at = $order->updated_at = $at;
                $order->save();
                foreach ($lines as $product) {
                    $order->items()->create(['product_id' => null, 'name' => $product->name, 'image' => $product->image, 'price' => $product->price, 'quantity' => 1]);
                }
                $order->events()->create(['status' => $status, 'message' => 'Demo order']);
            }

            $pages = [['/', 'Home'], ['/collections/honey', 'Honey'], ['/collections/gurr', 'Gurr'], ['/products/sundarban-honey-1kg', 'Sundarban Honey 1kg'], ['/checkout', 'Checkout'], ['/combos', 'Combos']];
            $rows = [];
            for ($i = 0; $i < 1800; $i++) {
                $at = now()->subDays((int) floor(30 * (random_int(0, 1000) / 1000) ** 1.3))->setTime(min(23, max(0, (int) round(16 + 5 * (random_int(-100, 100) / 100)))), random_int(0, 59));
                $at = $at->isFuture() ? now()->subMinutes(random_int(1, 300)) : $at;
                $page = $pages[min(5, (int) floor(6 * (random_int(0, 999) / 1000) ** 1.6))];
                $person = random_int(1, 600);
                mt_srand($person);
                $rows[] = [
                    'visitor_id' => "demo-{$person}", 'ip' => '203.0.113.'.($person % 250), 'path' => $page[0], 'title' => $page[1],
                    'source' => ['Facebook', 'Facebook', 'Google', 'Google', 'Direct', 'Instagram'][mt_rand(0, 5)], 'device' => ['Mobile', 'Mobile', 'Mobile', 'Desktop', 'Tablet'][mt_rand(0, 4)],
                    'browser' => ['Chrome', 'Chrome', 'Facebook app', 'Safari'][mt_rand(0, 3)], 'os' => ['Android', 'Android', 'Windows', 'iOS'][mt_rand(0, 3)], 'seconds' => random_int(0, 240), 'created_at' => $at,
                ];
                mt_srand();
            }
            usort($rows, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);
            foreach (array_chunk($rows, 80) as $chunk) {
                Visit::insert($chunk);
            }
        });
    }
}
