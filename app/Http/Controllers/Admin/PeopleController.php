<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Visit;
use App\Services\CustomerMessenger;
use App\Services\PasswordHelp;
use App\Services\ShopMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PeopleController extends Controller
{
    public function customers(Request $request)
    {
        $search = Str::limit(trim((string) $request->string('q')), 80, '');

        return view('admin.customers.index', [
            'search' => $search,
            'customers' => User::where('role', 'customer')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                ->withCount('orders')->withSum(['orders as spent' => fn ($q) => $q->where('status', 'delivered')], 'total')
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function customer(User $user)
    {
        abort_if($user->isStaff(), 404);

        return view('admin.customers.show', [
            'customer' => $user->load('addresses'),
            'orders' => $user->orders()->latest('id')->paginate(15),
            'spent' => (float) $user->orders()->where('status', 'delivered')->sum('total'),
            'tickets' => $user->tickets()->latest('updated_at')->limit(10)->get(),
            'reviews' => $user->reviews()->count(),
            'wishes' => $user->wishlist()->count(),
            'seen' => Visit::where('user_id', $user->id)->latest('id')->first(),
        ]);
    }

    public function toggleCustomer(User $user)
    {
        abort_if($user->isStaff(), 403);
        $user->forceFill(['is_blocked' => ! $user->is_blocked, 'remember_token' => Str::random(60)])->save();

        return back()->with('ok', $user->is_blocked ? 'Customer blocked. This person cannot log in now.' : 'Customer unblocked');
    }

    /** The account goes for good. Orders stay, because the shop needs them for its books. */
    public function deleteCustomer(User $user)
    {
        abort_if($user->isStaff(), 403);
        if (str_starts_with((string) $user->avatar, 'uploads/avatars/')) {
            Storage::disk('uploads')->delete(Str::after($user->avatar, 'uploads/'));
        }
        $user->delete();

        return redirect()->route('admin.customers')->with('ok', "The account of {$user->name} is deleted. Old orders are still in Orders.");
    }

    public function messageCustomer(Request $request, User $user, CustomerMessenger $messenger)
    {
        abort_if($user->isStaff(), 403);
        $data = $request->validate(['subject' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:3000']]);
        $mailed = $messenger->start($user, $data['subject'], $data['body'], $request->user());

        return back()->with('ok', $mailed ? 'Message sent to the account and by email.' : 'Message sent to the account. It did not go by email.');
    }

    /** Several customers at once, picked in the list. */
    public function messageMany(Request $request, CustomerMessenger $messenger)
    {
        $data = $request->validate([
            'customers' => ['required', 'array', 'max:50'],
            'customers.*' => ['integer'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
        ], ['customers.required' => 'Please tick at least one customer.']);
        $people = User::where('role', 'customer')->whereIn('id', $data['customers'])->get();
        set_time_limit(300);
        $mailed = $people->filter(fn ($person) => $messenger->start($person, $data['subject'], $data['body'], $request->user()))->count();

        return back()->with('ok', "Message sent to {$people->count()} account(s), {$mailed} of them also by email.");
    }

    public function sendPassword(User $user, PasswordHelp $help, ShopMailer $mailer)
    {
        abort_if($user->isStaff() || ! $user->email, 403);
        if (! $mailer->configured()) {
            return back()->with('error', 'Email is not set up yet. The main admin can do it in Settings, Email.');
        }

        return $help->send($user) ? back()->with('ok', 'A link and a code for a new password are sent to '.$user->email) : back()->with('error', 'The email could not be sent: '.$mailer->advice());
    }

    public function reviews(Request $request)
    {
        $waiting = $request->query('show') !== 'all';

        return view('admin.reviews', ['waiting' => $waiting, 'reviews' => Review::with('product')->when($waiting, fn ($q) => $q->where('is_approved', false))->latest('id')->paginate(20)->withQueryString()]);
    }

    public function approveReview(Review $review)
    {
        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('ok', $review->is_approved ? 'Review is now on the site' : 'Review hidden');
    }

    public function deleteReview(Review $review)
    {
        $review->delete();

        return back()->with('ok', 'Review deleted');
    }

    public function tickets(Request $request)
    {
        $type = in_array($request->query('type'), ['support', 'message', 'agent'], true) ? $request->query('type') : null;

        return view('admin.tickets.index', ['type' => $type, 'tickets' => Ticket::with('user')->when($type, fn ($q) => $q->where('type', $type))->orderByRaw("case when status = 'open' then 0 else 1 end")->latest('updated_at')->paginate(20)->withQueryString()]);
    }

    public function ticket(Ticket $ticket)
    {
        return view('admin.tickets.show', ['ticket' => $ticket->load(['messages.user', 'user'])]);
    }

    public function replyTicket(Request $request, Ticket $ticket, CustomerMessenger $messenger)
    {
        $data = $request->validate(['body' => ['nullable', 'required_without:close', 'string', 'max:3000']]);
        $mailed = ! empty($data['body']) && $messenger->reply($ticket, $data['body'], $request->user());
        if ($request->boolean('close')) {
            $ticket->update(['status' => 'closed']);

            return back()->with('ok', 'Closed');
        }

        return back()->with('ok', $mailed ? 'Reply sent, also by email' : 'Reply saved');
    }
}
