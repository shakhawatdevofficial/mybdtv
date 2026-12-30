<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'package_name' => $this->package_name,
            'months' => $this->months,
            'coupon_code' => $this->coupon_code,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'total' => $this->total,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'ordered_at' => $this->created_at->format('d M Y, h:i A'),
            'paid_at' => $this->paid_at?->format('d M Y, h:i A'),
            'customer' => ['name' => $this->customer_name, 'email' => $this->customer_email, 'phone' => $this->customer_phone],
            'payment' => $this->whenLoaded('payment', fn (): array => [
                'gateway' => $this->payment->gateway->label(),
                'transaction_id' => $this->payment->transaction_id,
                'gateway_number' => $this->payment->gateway_number,
                'method' => $this->payment->method,
            ]),
            'subscription' => $this->whenLoaded('subscription', fn (): array => SubscriptionResource::make($this->subscription)->resolve($request)),
        ];
    }
}
