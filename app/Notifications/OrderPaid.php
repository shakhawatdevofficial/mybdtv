<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Notifications\Notification;

class OrderPaid extends Notification
{
    public function __construct(private Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @param  User  $notifiable
     * @return array{kind: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        $isAdmin = $notifiable->role === UserRole::Admin;
        $total = '৳'.number_format($this->order->total);

        return [
            'kind' => 'order',
            'title' => $isAdmin ? "New order: {$this->order->package_name}, {$total}" : "Your {$this->order->package_name} package is active",
            'body' => $isAdmin
                ? "{$this->order->customer_name} paid for order {$this->order->number}."
                : "Order {$this->order->number} is complete. Your subscription runs until {$this->order->subscription->ends_at->format('d M Y')}.",
            'url' => route($isAdmin ? 'admin.orders.show' : 'user.orders.show', $this->order, absolute: false),
        ];
    }
}
