<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Referral;
use App\Models\Ticket;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function dashboard(Request $request, Cart $cart)
    {
        $user = $request->user();

        return view('account.dashboard', [
            'stats' => [
                ['Total order placed', $user->orders()->count(), 'bag'],
                ['Running orders', $user->orders()->whereNotIn('status', ['delivered', 'cancelled', 'returned'])->count(), 'box'],
                ['Items in cart', $cart->count(), 'basket'],
                ["Product in wishlist's", $user->wishlist()->count(), 'heart'],
                ['Amount spent', number_format((float) $user->orders()->where('status', 'delivered')->sum('total')), 'taka'],
                ['Opened Tickets', $user->tickets()->where('status', '!=', 'closed')->count(), 'chat'],
            ],
            'orders' => $user->orders()->withSum('items', 'quantity')->latest('id')->limit(5)->get(),
            'wishlist' => $user->wishlist()->active()->with('comboItems.product')->limit(4)->get(),
        ]);
    }

    public function orders(Request $request)
    {
        return view('account.orders', ['orders' => $request->user()->orders()->withSum('items', 'quantity')->latest('id')->paginate(15)]);
    }

    public function referral(Request $request)
    {
        $user = $request->user();
        $rows = Referral::with('order')->where('user_id', $user->id)->latest('id')->paginate(15);
        $sum = fn (string $status) => (int) Referral::where('user_id', $user->id)->where('status', $status)->sum('points');

        return view('account.referral', [
            'rows' => $rows,
            'pending' => $sum('pending'),
            'added' => $sum('added'),
            'people' => \App\Models\User::where('referred_by', $user->id)->count(),
            'pendingAmount' => (float) Referral::where('referrals.user_id', $user->id)->where('referrals.status', 'pending')->join('orders', 'orders.id', '=', 'referrals.order_id')->sum('orders.total'),
        ]);
    }

    public function wishlist(Request $request)
    {
        return view('account.wishlist', ['products' => $request->user()->wishlist()->active()->with('comboItems.product')->get()]);
    }

    public function toggleWish(Request $request, Product $product)
    {
        $change = $request->user()->wishlist()->toggle($product->id);
        $added = $change['attached'] !== [];

        return $request->expectsJson()
            ? response()->json(['added' => $added, 'message' => $added ? __('Added to wishlist') : __('Removed from wishlist')])
            : back()->with('ok', $added ? __('Added to wishlist') : __('Removed from wishlist'));
    }

    public function clearWishlist(Request $request)
    {
        $request->user()->wishlist()->detach();

        return back()->with('ok', __('Wishlist cleared'));
    }

    public function coupons(Cart $cart)
    {
        return view('account.coupons', ['coupons' => Coupon::usable()->latest('id')->get(), 'applied' => $cart->coupon()]);
    }

    public function addresses(Request $request)
    {
        return view('account.addresses', ['addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get()]);
    }

    public function saveAddress(Request $request)
    {
        $request->merge(['phone' => bd_phone((string) $request->string('phone'))]);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string'],
            'address' => ['required', 'string', 'max:250'],
            'district' => ['required', Rule::in(array_keys(config('locations')))],
            'thana' => ['nullable', Rule::in(config('locations')[(string) $request->string('district')] ?? [])],
        ], ['phone.required' => __('Please write a valid mobile number, like 017XXXXXXXX')]);
        $user = $request->user();
        DB::transaction(function () use ($user, $data, $request) {
            $default = $request->boolean('is_default') || $user->addresses()->doesntExist();
            if ($default) {
                $user->addresses()->update(['is_default' => false]);
            }
            $user->addresses()->create($data + ['is_default' => $default]);
        });

        return back()->with('ok', __('Address saved'));
    }

    public function deleteAddress(Request $request, int $id)
    {
        $request->user()->addresses()->findOrFail($id)->delete();

        return back()->with('ok', __('Address deleted'));
    }

    public function payments(Request $request)
    {
        $mine = fn () => Payment::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id));
        $paid = fn () => $mine()->where('status', 'paid');

        return view('account.payments', [
            'month' => (float) $paid()->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'half' => (float) $paid()->where('created_at', '>=', now()->subMonths(6))->sum('amount'),
            'total' => (float) $paid()->sum('amount'),
            'payments' => $mine()->with('order')->latest('id')->paginate(15),
        ]);
    }

    public function reviews(Request $request)
    {
        return view('account.reviews', ['reviews' => $request->user()->reviews()->with('product')->latest('id')->paginate(15)]);
    }

    public function tickets(Request $request)
    {
        $tickets = $request->user()->tickets()->with('messages')->orderByDesc('updated_at')->orderByDesc('id')->paginate(10);
        // The page still shows "New" this time. The date stays, so that reading does not reorder the list.
        Ticket::withoutTimestamps(fn () => $request->user()->tickets()->whereIn('id', $tickets->pluck('id'))->where('is_unread', true)->update(['is_unread' => false]));

        return view('account.tickets', compact('tickets'));
    }

    public function saveTicket(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:3000']]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $ticket = $user->tickets()->create(['subject' => $data['subject'], 'name' => $user->name, 'phone' => $user->phone ?? $user->email]);
            $ticket->messages()->create(['body' => $data['body']]);
        });

        return back()->with('ok', __('Ticket created'));
    }

    public function replyTicket(Request $request, int $id)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $ticket = $request->user()->tickets()->findOrFail($id);
        $ticket->messages()->create($data);
        $ticket->update(['status' => 'open']);

        return back()->with('ok', __('Reply sent'));
    }

    public function specialDays(Request $request)
    {
        return view('account.special-days', ['days' => $request->user()->specialDays()->orderBy('date')->get()]);
    }

    public function saveSpecialDay(Request $request)
    {
        $request->user()->specialDays()->create($request->validate(['title' => ['required', 'string', 'max:100'], 'date' => ['required', 'date']]));

        return back()->with('ok', __('Special day added'));
    }

    public function deleteSpecialDay(Request $request, int $id)
    {
        $request->user()->specialDays()->findOrFail($id)->delete();

        return back()->with('ok', __('Special day deleted'));
    }

    public function profile()
    {
        return view('account.profile');
    }

    public function saveProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:250'],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $data['avatar'] = 'uploads/'.$request->file('photo')->store('avatars', 'uploads');
        }
        $request->user()->update($data);

        return back()->with('ok', __('Profile saved'));
    }

    /** The phone or email is a way to log in, so changing it needs the password. */
    public function saveContact(Request $request)
    {
        $user = $request->user();
        $field = $request->input('field') === 'phone' ? 'phone' : 'email';
        if ($field === 'phone') {
            $request->merge(['phone' => bd_phone((string) $request->string('phone'))]);
        } else {
            $request->merge(['email' => mb_strtolower(trim((string) $request->string('email')))]);
        }
        $data = $request->validate([
            $field => ['required', $field === 'email' ? 'email' : 'string', 'max:150', Rule::unique('users')->ignore($user->id)],
            'current_password' => $this->passwordRule($request),
        ], ['phone.required' => __('Please write a valid mobile number, like 017XXXXXXXX')]);
        $user->fill([$field => $data[$field]]);
        if ($field === 'email' && $user->isDirty('email')) {
            $user->forceFill(['email_verified_at' => null]);
        }
        $user->save();

        return back()->with('ok', __(ucfirst($field).' changed'));
    }

    public function password()
    {
        return view('account.password');
    }

    public function savePassword(Request $request)
    {
        $data = $request->validate(['current_password' => $this->passwordRule($request), 'password' => ['required', 'confirmed', Password::min(8)]]);
        $request->user()->forceFill(['password' => $data['password'], 'has_password' => true])->save();

        return back()->with('ok', __('Password updated'));
    }

    public function agent(Request $request)
    {
        return view('account.agent', ['application' => $request->user()->tickets()->where('type', 'agent')->latest('id')->first()]);
    }

    public function saveAgent(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20'], 'area' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:2000']]);
        $user = $request->user();
        abort_if($user->tickets()->where('type', 'agent')->where('status', '!=', 'closed')->exists(), 422, __('You have applied already.'));
        DB::transaction(function () use ($user, $data) {
            $ticket = $user->tickets()->create(['type' => 'agent', 'subject' => 'Agent application: '.$data['area'], 'name' => $user->name, 'phone' => $data['phone']]);
            $ticket->messages()->create(['body' => $data['body']]);
        });

        return back()->with('ok', __('Application sent. We will contact you.'));
    }

    public function destroy(Request $request)
    {
        $request->validate(['current_password' => $this->passwordRule($request)]);
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('ok', __('Your account has been deleted.'));
    }

    /** People who joined by OTP or Google have no password to repeat. */
    private function passwordRule(Request $request): array
    {
        return $request->user()->has_password ? ['required', 'current_password'] : ['nullable'];
    }
}
