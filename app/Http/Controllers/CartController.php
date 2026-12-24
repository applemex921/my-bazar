<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show(Request $request)
    {
        return $this->answer($request);
    }

    /** "add" raises the quantity, "set" replaces it. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'mode' => ['nullable', 'in:add,set'],
        ]);
        $product = Product::active()->with('comboItems.product')->findOrFail($data['product_id']);
        $before = $this->cart->quantity($product->id);
        $wanted = ($data['mode'] ?? 'set') === 'add' ? $before + $data['quantity'] : $data['quantity'];
        $stored = $this->cart->set($product, $wanted);

        if ($stored < $wanted) {
            $message = $stored === 0 ? __('This product is out of stock') : __('Only :n left in stock', ['n' => $stored]);

            return $this->answer($request, $message, $stored > 0 && $stored > $before ? 200 : 422);
        }

        return $this->answer($request, $stored === 0 ? __('Removed from cart') : ($before === 0 ? __('Added to Cart') : __('Cart updated')));
    }

    public function destroy(Request $request, int $product)
    {
        $this->cart->remove($product);

        return $this->answer($request, __('Removed from cart'));
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']], ['code.required' => __('Please enter a coupon')]);
        $coupon = Coupon::usable()->where('code', strtoupper(trim($data['code'])))->first();
        if ($problem = $this->cart->couponProblem($coupon)) {
            return $this->answer($request, $problem, 422);
        }
        session(['coupon' => $coupon->code]);

        return $this->answer($request, __('Coupon applied'));
    }

    public function removeCoupon(Request $request)
    {
        session()->forget('coupon');

        return $this->answer($request, __('Coupon removed'));
    }

    private function answer(Request $request, ?string $message = null, int $status = 200)
    {
        $district = is_string($request->input('district')) ? $request->input('district') : null;

        return response()->json([
            'message' => $message,
            'summary' => $this->cart->summary($district),
            'quantities' => (object) $this->cart->quantities(),
            'drawer' => view('partials.cart-drawer', ['cart' => $this->cart, 'suggested' => $this->suggested()])->render(),
            'review' => view('partials.order-review', ['cart' => $this->cart])->render(),
        ], $status);
    }

    private function suggested()
    {
        return Product::active()->where('is_combo', false)->where('stock', '>', 0)->whereNotIn('id', array_keys($this->cart->quantities()))
            ->orderByDesc('is_suggested')->orderByDesc('sold')->orderBy('id')->limit(8)->get();
    }
}
