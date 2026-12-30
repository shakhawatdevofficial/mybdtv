<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Support\SubscriptionPlan;
use LogicException;

/**
 * Marks an order as paid and starts its subscription. It must run in a transaction that has locked the customer.
 */
class CompleteOrder
{
    public function handle(Order $order): void
    {
        if ($order->status === PaymentStatus::Paid) {
            throw new LogicException("Order {$order->number} is already complete.");
        }

        $order->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

        // The account may be deleted while the payment is going on.
        if ($order->user === null) {
            return;
        }

        $plan = SubscriptionPlan::for($order->user, $order->package_id, $order->months);
        $plan->replaced->each->update(['replaced_at' => now()]);

        $order->subscription()->create([
            'user_id' => $order->user_id,
            'package_id' => $order->package_id,
            'package_name' => $order->package_name,
            'starts_at' => $plan->startsAt,
            'ends_at' => $plan->endsAt,
        ]);
    }
}
