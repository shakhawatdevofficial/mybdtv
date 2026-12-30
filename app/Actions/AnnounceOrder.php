<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPaid;
use App\Support\OutgoingMail;

/**
 * Tells the customer and the admins about a paid order, in the panel and by email.
 */
class AnnounceOrder
{
    /**
     * The payment is already saved, so a problem here is reported but never shown to the customer.
     */
    public function handle(Order $order): void
    {
        rescue(function () use ($order): void {
            $order->load(['user', 'payment', 'subscription']);

            User::query()
                ->where('role', UserRole::Admin)
                ->where('is_active', true)
                ->get()
                ->when($order->user, fn ($recipients) => $recipients->push($order->user))
                ->each(function (User $recipient) use ($order): void {
                    $recipient->notify(new OrderPaid($order));
                    OutgoingMail::send($recipient, new OrderPaidMail($order, isForAdmin: $recipient->role === UserRole::Admin));
                });
        });
    }
}
