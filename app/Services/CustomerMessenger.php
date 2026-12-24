<?php

namespace App\Services;

use App\Mail\ShopMail;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Messages from the shop to a customer: kept in the customer's account and also sent by email. */
class CustomerMessenger
{
    public function __construct(private ShopMailer $mailer) {}

    /** Starts a new talk with a customer who has an account. */
    public function start(User $customer, string $subject, string $body, User $by): bool
    {
        $ticket = DB::transaction(function () use ($customer, $subject, $body, $by) {
            $ticket = $customer->tickets()->create([
                'subject' => $subject, 'name' => $customer->name, 'phone' => $customer->phone ?? $customer->email, 'status' => 'answered', 'is_unread' => true,
            ]);
            $ticket->messages()->create(['body' => $body, 'from_admin' => true, 'user_id' => $by->id]);

            return $ticket;
        });

        return $this->mail($customer->email, $subject, $body, $ticket);
    }

    public function reply(Ticket $ticket, string $body, User $by): bool
    {
        $ticket->messages()->create(['body' => $body, 'from_admin' => true, 'user_id' => $by->id]);
        $ticket->update(['status' => 'answered', 'is_unread' => (bool) $ticket->user_id]);

        return $this->mail($ticket->user?->email, 'Reply: '.$ticket->subject, $body, $ticket);
    }

    /** For someone who ordered without an account: email only. */
    public function email(string $to, string $subject, string $body): bool
    {
        return $this->mail($to, $subject, $body, null);
    }

    private function mail(?string $to, string $subject, string $body, ?Ticket $ticket): bool
    {
        if (! $to || ! $this->mailer->configured()) {
            return false;
        }

        return $this->mailer->send($to, new ShopMail(
            $subject, [$body], $ticket?->user_id ? 'Read and reply' : null, $ticket?->user_id ? route('account.tickets') : null,
        ), 'message');
    }
}
